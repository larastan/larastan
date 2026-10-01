<?php

declare(strict_types=1);

namespace Larastan\Larastan;

use Larastan\Larastan\Concerns\HasContainer;
use PHPStan\DependencyInjection\AutowiredParameter;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\PhpDoc\StubFilesExtension;
use SplFileInfo;
use Symfony\Component\Finder\Finder;
use Throwable;

use function array_keys;
use function array_values;
use function in_array;
use function iterator_to_array;
use function version_compare;

#[AutowiredService]
final class LarastanStubFilesExtension implements StubFilesExtension
{
    use HasContainer;

    private const REDIS_STUB_PATHS = [
        'Redis/Facade.stub',
        'Redis/PhpRedisFacade.stub',
        'Redis/PredisFacade.stub',
        'Redis/Connection.stub',
        'Redis/PhpRedisConnection.stub',
        'Redis/PredisConnection.stub',
    ];

    /** @param 'phpredis'|'predis'|null $redisDriver */
    public function __construct(
        #[AutowiredParameter]
        private string|null $redisDriver,
        #[AutowiredParameter]
        private bool $checkFormRequestTypes = false,
    ) {
    }

    /** @inheritDoc */
    public function getFiles(): array
    {
        $files = [];
        $roots = [__DIR__ . '/../stubs'];

        if ($this->checkFormRequestTypes) {
            // Feature stubs replace the regular ones that share their relative path.
            $roots[] = __DIR__ . '/../stubs/formRequest';
        }

        $allowedRedisStubs = $this->redisStubPathsForDriver($this->resolveRedisDriver());

        foreach ($roots as $root) {
            $stubDirectories = Finder::create()->directories()->name('/^\d+/')->in($root)->depth(0);

            // Include only applicable versions
            $stubDirectories
                ->filter(static fn (SplFileInfo $directory): bool => version_compare($directory->getFilename(), LARAVEL_VERSION, '<='))
                ->sort(static fn (SplFileInfo $a, SplFileInfo $b): int => version_compare($a->getFilename(), $b->getFilename()));

            $stubDirs = [$root . '/common', ...array_keys(iterator_to_array($stubDirectories))];

            $stubFiles = Finder::create()->files()->name('*.stub')->in($stubDirs);

            foreach ($stubFiles as $stubFile) {
                $relative = $stubFile->getRelativePathname();

                if (in_array($relative, self::REDIS_STUB_PATHS, true) && ! in_array($relative, $allowedRedisStubs, true)) {
                    continue;
                }

                $files[$relative] = $stubFile->getRealPath();
            }
        }

        return array_values($files);
    }

    /** @return 'phpredis'|'predis'|'generic' */
    private function resolveRedisDriver(): string
    {
        if ($this->redisDriver === 'phpredis' || $this->redisDriver === 'predis') {
            return $this->redisDriver;
        }

        try {
            $config = $this->getContainer()->get('config');
        } catch (Throwable) {
            return 'generic';
        }

        if ($config === null) {
            return 'generic';
        }

        $client = $config->get('database.redis.client');

        if ($client === 'phpredis' || $client === 'predis') {
            return $client;
        }

        return 'generic';
    }

    /**
     * @param 'phpredis'|'predis'|'generic' $driver
     *
     * @return list<string>
     */
    private function redisStubPathsForDriver(string $driver): array
    {
        return match ($driver) {
            'phpredis' => [
                'Redis/PhpRedisFacade.stub',
                'Redis/PhpRedisConnection.stub',
            ],
            'predis' => [
                'Redis/PredisFacade.stub',
                'Redis/PredisConnection.stub',
            ],
            'generic' => [
                'Redis/Facade.stub',
                'Redis/Connection.stub',
            ],
        };
    }
}
