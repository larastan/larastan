<?php

declare(strict_types=1);

namespace Larastan\Larastan\Properties;

use PHPStan\Analyser\ResultCache\ResultCacheValueExtension;
use PHPStan\DependencyInjection\AutowiredParameter;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\File\FileHelper;

use function array_map;
use function count;
use function explode;
use function hash;
use function implode;
use function rtrim;
use function serialize;
use function str_starts_with;
use function strlen;
use function substr;

/**
 * The value behind a model's dependency on its database table: what the migrations and the schema
 * dumps say about the table, see SchemaFingerprinter. A comment, a new index or a migration of
 * another table re-analyses nothing.
 *
 * The key is the table name, the migration paths and the schema dump paths, separated by NUL bytes.
 * The paths are part of the key because the value is computed again when the result cache is
 * restored, before the application is booted, so the default paths from database_path() cannot be
 * resolved then. An empty table name stands for every table.
 *
 * @internal
 */
#[AutowiredService]
final class SchemaTableResultCacheValueExtension implements ResultCacheValueExtension
{
    private const PATH_SEPARATOR = "\x1F";

    /** @var array<string, array<string, list<string>>> */
    private array $fingerprints = [];

    private readonly string $workingDirectory;

    public function __construct(
        private readonly MigrationHelper $migrationHelper,
        private readonly SquashedMigrationHelper $squashedMigrationHelper,
        private readonly SchemaFingerprinter $schemaFingerprinter,
        private readonly FileHelper $fileHelper,
        #[AutowiredParameter(ref: '%currentWorkingDirectory%')]
        string $workingDirectory,
    ) {
        $this->workingDirectory = rtrim($fileHelper->normalizePath($workingDirectory), '/\\') . '/';
    }

    /**
     * @param list<string> $migrationPaths
     * @param list<string> $schemaPaths
     */
    public static function createKey(string $table, array $migrationPaths, array $schemaPaths): string
    {
        return implode("\0", [
            $table,
            implode(self::PATH_SEPARATOR, $migrationPaths),
            implode(self::PATH_SEPARATOR, $schemaPaths),
        ]);
    }

    public function getValue(string $key): string
    {
        [$table, $migrationPaths, $schemaPaths] = self::splitKey($key);

        $fingerprints = $this->getFingerprints($migrationPaths, $schemaPaths);

        if ($table === '') {
            return hash('xxh128', serialize($fingerprints));
        }

        // The statements under an empty name can be about any table
        return hash('xxh128', serialize([$fingerprints[$table] ?? [], $fingerprints[''] ?? []]));
    }

    public function keyToResultCache(string $key): string
    {
        [$table, $migrationPaths, $schemaPaths] = self::splitKey($key);

        return self::createKey(
            $table,
            array_map($this->relativizePath(...), $migrationPaths),
            array_map($this->relativizePath(...), $schemaPaths),
        );
    }

    public function keyFromResultCache(string $storedKey): string
    {
        [$table, $migrationPaths, $schemaPaths] = self::splitKey($storedKey);

        return self::createKey(
            $table,
            DirectoryResolver::absolutize($migrationPaths, $this->fileHelper),
            DirectoryResolver::absolutize($schemaPaths, $this->fileHelper),
        );
    }

    /**
     * @param list<string> $migrationPaths
     * @param list<string> $schemaPaths
     *
     * @return array<string, list<string>>
     */
    private function getFingerprints(array $migrationPaths, array $schemaPaths): array
    {
        return $this->fingerprints[self::createKey('', $migrationPaths, $schemaPaths)] ??= $this->schemaFingerprinter->fingerprint(
            $this->migrationHelper->findMigrationFiles(DirectoryResolver::resolve($migrationPaths, $this->fileHelper)),
            $this->squashedMigrationHelper->findSchemaFiles(DirectoryResolver::resolve($schemaPaths, $this->fileHelper)),
        );
    }

    private function relativizePath(string $path): string
    {
        if (! str_starts_with($path, $this->workingDirectory)) {
            return $path;
        }

        return substr($path, strlen($this->workingDirectory));
    }

    /** @return array{string, list<string>, list<string>} */
    private static function splitKey(string $key): array
    {
        $parts = explode("\0", $key);

        if (count($parts) !== 3) {
            return [$key, [], []];
        }

        return [$parts[0], self::splitPaths($parts[1]), self::splitPaths($parts[2])];
    }

    /** @return list<string> */
    private static function splitPaths(string $paths): array
    {
        if ($paths === '') {
            return [];
        }

        return explode(self::PATH_SEPARATOR, $paths);
    }
}
