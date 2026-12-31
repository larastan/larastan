<?php

declare(strict_types=1);

namespace Tests\Unit;

use ErrorException;
use FilesystemIterator;
use Illuminate\Filesystem\Filesystem;
use Larastan\Larastan\ApplicationResolver;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use SplFileInfo;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;

use function basename;
use function bin2hex;
use function copy;
use function file_put_contents;
use function json_decode;
use function mkdir;
use function Orchestra\Testbench\default_skeleton_path;
use function random_bytes;
use function realpath;
use function restore_error_handler;
use function set_error_handler;
use function str_contains;
use function strpos;
use function substr;
use function sys_get_temp_dir;
use function trim;

use const DIRECTORY_SEPARATOR;
use const JSON_THROW_ON_ERROR;
use const PHP_BINARY;
use const PHP_OS_FAMILY;

#[CoversClass(ApplicationResolver::class)]
final class ApplicationResolverTest extends TestCase
{
    private string $skeleton;

    private Filesystem $files;

    protected function setUp(): void
    {
        $this->files    = new Filesystem();
        $this->skeleton = sys_get_temp_dir() . '/larastan-resolver-test-' . bin2hex(random_bytes(12));
        self::assertTrue(mkdir($this->skeleton));

        /** @var SplFileInfo $item */
        foreach (new FilesystemIterator(default_skeleton_path()) as $item) {
            if ($item->getFilename() === 'vendor') {
                continue;
            }

            $destination = $this->skeleton . '/' . $item->getFilename();

            if ($item->isDir()) {
                self::assertTrue($this->files->copyDirectory($item->getPathname(), $destination));
            } else {
                self::assertTrue(copy($item->getPathname(), $destination));
            }
        }

        $this->files->ensureDirectoryExists($this->skeleton . '/vendor/composer');
        self::assertTrue(copy(__DIR__ . '/../../vendor/autoload.php', $this->skeleton . '/vendor/autoload.php'));
        self::assertTrue(copy(__DIR__ . '/../../vendor/composer/installed.json', $this->skeleton . '/vendor/composer/installed.json'));
        $_ENV['APP_BASE_PATH'] = $this->skeleton;
    }

    protected function tearDown(): void
    {
        unset($_ENV['APP_BASE_PATH']);
        self::assertSame(realpath($this->skeleton) . DIRECTORY_SEPARATOR . 'vendor', realpath($this->skeleton . '/vendor'));
        self::assertTrue($this->files->deleteDirectory($this->skeleton));
    }

    #[Test]
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function child_processes_do_not_inherit_the_parents_service_manifest(): void
    {
        [$first, $firstInput, $firstPath] = $this->startWorker();

        try {
            $secondPath = $this->spawnChild($first, $firstInput);
            self::assertNotSame($firstPath, $secondPath);
            self::assertFileExists($firstPath);
            self::assertFileExists($secondPath);
        } finally {
            $firstInput->close();
            $first->wait();
        }
    }

    #[Test]
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function user_configured_service_manifest_is_not_deleted(): void
    {
        $customPath = $this->skeleton . '/bootstrap/cache/custom-services.php';
        self::assertNotFalse(file_put_contents($customPath, '<?php return null;'));
        [$worker, $input, $manifest] = $this->startWorker('bootstrap/cache/custom-services.php');
        self::assertSame(realpath($customPath), realpath($manifest));
        $input->close();
        $worker->wait();
        self::assertFileExists($customPath);
    }

    #[Test]
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function a_manifest_slot_can_be_reused_after_a_worker_is_terminated(): void
    {
        [$first, $input, $firstPath] = $this->startWorker();
        $first->stop(0);
        $input->close();

        [$second, $secondInput, $secondPath] = $this->startWorker();

        try {
            self::assertSame($firstPath, $secondPath);
        } finally {
            $secondInput->close();
            $second->wait();
        }
    }

    #[Test]
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function a_locked_service_manifest_does_not_block_another_worker_on_windows(): void
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            self::markTestSkipped('Windows file sharing semantics are required.');
        }

        [$first, $firstInput, $firstPath] = $this->startWorker();
        $lockInput                        = new InputStream();
        $lock                             = new Process([
            'powershell.exe',
            '-NoProfile',
            '-NonInteractive',
            '-Command',
            '$file = [System.IO.File]::Open($env:LARASTAN_LOCK_MANIFEST, [System.IO.FileMode]::Open, [System.IO.FileAccess]::Read, [System.IO.FileShare]::ReadWrite); [Console]::WriteLine("READY"); [Console]::In.ReadLine() | Out-Null; $file.Dispose()',
        ], null, ['LARASTAN_LOCK_MANIFEST' => $firstPath]);
        $lock->setInput($lockInput);

        try {
            self::assertNotFalse(file_put_contents($firstPath, '<?php return ["providers" => []];'));
            $lock->start();
            self::assertTrue($lock->waitUntil(static fn ($type, $output): bool => str_contains($output, 'READY')));

            set_error_handler(static function (int $severity, string $message): never {
                throw new ErrorException($message, 0, $severity);
            });

            try {
                $this->files->replace($firstPath, '<?php return [];');
                self::fail('Replacing a manifest held without delete sharing should fail on Windows.');
            } catch (ErrorException $exception) {
                self::assertStringContainsString('Access is denied', $exception->getMessage());
            } finally {
                restore_error_handler();
            }

            $shared = new Process(
                [PHP_BINARY, '-d', 'opcache.enable_cli=0', __DIR__ . '/data/application-resolver-worker.php', $this->skeleton],
                null,
                ['APP_SERVICES_CACHE' => 'bootstrap/cache/' . basename($firstPath)],
            );
            $shared->run();
            $sharedOutput = $shared->getOutput() . $shared->getErrorOutput();
            self::assertStringContainsString('Access is denied', $sharedOutput);
            self::assertStringNotContainsString('MANIFEST:', $sharedOutput);

            $secondPath = $this->spawnChild($first, $firstInput);
            self::assertNotSame($firstPath, $secondPath);
            self::assertFileExists($secondPath);
        } finally {
            $lockInput->close();
            $lock->wait();
            $firstInput->close();
            $first->wait();
        }
    }

    /** @return array{Process, InputStream, string} */
    private function startWorker(string|null $configuredManifest = null): array
    {
        $input   = new InputStream();
        $process = new Process(
            [PHP_BINARY, '-d', 'opcache.enable_cli=0', __DIR__ . '/data/application-resolver-worker.php', $this->skeleton],
            null,
            $configuredManifest === null ? null : ['APP_SERVICES_CACHE' => $configuredManifest],
        );
        $process->setInput($input);
        $process->start();
        self::assertTrue(
            $process->waitUntil(static fn ($type, $output): bool => str_contains($output, 'MANIFEST:')),
            $process->getErrorOutput(),
        );

        $data = json_decode(trim(substr($process->getOutput(), 9)), true, flags: JSON_THROW_ON_ERROR);

        return [$process, $input, $data['manifest']];
    }

    private function spawnChild(Process $worker, InputStream $input): string
    {
        $input->write("SPAWN\n");
        self::assertTrue(
            $worker->waitUntil(static fn ($type, $output): bool => str_contains($output, 'CHILD:')),
            $worker->getErrorOutput(),
        );

        $output   = $worker->getOutput();
        $position = strpos($output, 'CHILD:');
        self::assertNotFalse($position);
        $data = json_decode(trim(substr($output, $position + 6)), true, flags: JSON_THROW_ON_ERROR);

        return $data['manifest'];
    }
}
