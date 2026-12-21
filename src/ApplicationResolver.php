<?php

declare(strict_types=1);

namespace Larastan\Larastan;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\PackageManifest;
use Illuminate\Support\Env;
use Larastan\Larastan\Internal\ComposerHelper;
use Orchestra\Testbench\Foundation\Application as Testbench;
use Orchestra\Testbench\Foundation\Bootstrap\CreateVendorSymlink;
use Orchestra\Testbench\Foundation\Config;
use ReflectionException;
use RuntimeException;

use function class_exists;
use function define;
use function defined;
use function fclose;
use function file_exists;
use function flock;
use function fopen;
use function getcwd;
use function getmypid;
use function is_resource;
use function sprintf;

use const DIRECTORY_SEPARATOR;
use const LOCK_EX;
use const LOCK_NB;

/** @internal */
final class ApplicationResolver
{
    /**
     * Create symlink on vendor path.
     */
    public static function createSymlinkToVendorPath(Application $app, string $vendorDir): void
    {
        if (class_exists(CreateVendorSymlink::class)) {
            (new CreateVendorSymlink($vendorDir))->bootstrap($app);

            return;
        }

        $filesystem = new Filesystem();

        $laravelVendorPath = $app->basePath('vendor');

        if (
            sprintf('%s/autoload.php', $laravelVendorPath) !== sprintf('%s/autoload.php', $vendorDir)
        ) {
            if ($filesystem->exists($app->bootstrapPath('cache/packages.php'))) {
                $filesystem->delete($app->bootstrapPath('cache/packages.php'));
            }

            $filesystem->delete($laravelVendorPath);
            $filesystem->link($vendorDir, $laravelVendorPath);
        }

        $app->flush();
    }

    private static function isolateServiceManifest(string $basePath): void
    {
        static $lock      = null;
        static $owner     = null;
        static $cachePath = null;

        if ($owner !== null && $owner !== getmypid()) {
            if (is_resource($lock)) {
                fclose($lock);
            }

            if (($_SERVER['APP_SERVICES_CACHE'] ?? null) === $cachePath) {
                unset($_SERVER['APP_SERVICES_CACHE']);
            }

            $lock = $owner = $cachePath = null;
        }

        if (Env::get('APP_SERVICES_CACHE') !== null) {
            return;
        }

        $cacheDirectory = $basePath . DIRECTORY_SEPARATOR . 'bootstrap' . DIRECTORY_SEPARATOR . 'cache';

        // Keep the lock for the process lifetime, so slots can be reused even if a worker exits abruptly.
        for ($slot = 0;; $slot++) {
            $lockPath  = $cacheDirectory . DIRECTORY_SEPARATOR . sprintf('larastan-services-%d.lock', $slot);
            $candidate = fopen($lockPath, 'c');

            if ($candidate === false) {
                throw new RuntimeException(sprintf('Unable to open the service manifest lock: %s', $lockPath));
            }

            if (flock($candidate, LOCK_EX | LOCK_NB, $wouldBlock)) {
                $lock = $candidate;
                break;
            }

            fclose($candidate);

            if (! $wouldBlock) {
                throw new RuntimeException(sprintf('Unable to lock the service manifest: %s', $lockPath));
            }
        }

        $owner                         = getmypid();
        $cachePath                     = sprintf('bootstrap/cache/larastan-services-%d.php', $slot);
        $_SERVER['APP_SERVICES_CACHE'] = $cachePath;
    }

    /**
     * Creates an application and registers service providers found.
     *
     * @throws ReflectionException
     */
    public static function resolve(): Application
    {
        /** @var non-empty-string $workingPath */
        $workingPath = getcwd();

        if (! defined('TESTBENCH_WORKING_PATH')) {
            define('TESTBENCH_WORKING_PATH', $workingPath);
        }

        $composerConfig = ComposerHelper::getComposerConfig($workingPath);

        if ($composerConfig) {
            $vendorDir = ComposerHelper::getVendorDirFromComposerConfig($workingPath, $composerConfig);
        } else {
            $vendorDir = $workingPath . '/vendor';
        }

        $config   = class_exists(Config::class) ? Config::loadFromYaml($workingPath) : null;
        $basePath = $config === null ? Testbench::applicationBasePath() : ($config['laravel'] ?? Testbench::applicationBasePath());
        self::isolateServiceManifest($basePath);

        $resolvingCallback = static function ($app): void {
            $packageManifest = $app->make(PackageManifest::class);

            if ($packageManifest->manifestPath === null || file_exists($packageManifest->manifestPath)) {
                return;
            }

            $packageManifest->build();
        };

        if ($config !== null) {
            self::createSymlinkToVendorPath(Testbench::create($config['laravel'], null, ['extra' => ['dont-discover' => ['*']]]), $vendorDir);

            return Testbench::create(
                $config['laravel'],
                $resolvingCallback,
                ['enabled_package_discoveries' => true, 'extra' => $config->getExtraAttributes()],
            );
        }

        self::createSymlinkToVendorPath(Testbench::create(Testbench::applicationBasePath(), null, ['extra' => ['dont-discover' => ['*']]]), $vendorDir);

        return Testbench::create(
            null,
            $resolvingCallback,
            ['enabled_package_discoveries' => true],
        );
    }
}
