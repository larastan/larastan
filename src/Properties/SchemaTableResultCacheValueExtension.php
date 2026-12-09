<?php

declare(strict_types=1);

namespace Larastan\Larastan\Properties;

use PHPStan\Analyser\ResultCache\ResultCacheValueExtension;
use PHPStan\DependencyInjection\AutowiredParameter;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\File\FileHelper;

use function array_key_exists;
use function array_map;
use function count;
use function explode;
use function hash;
use function implode;
use function ksort;
use function rtrim;
use function serialize;
use function str_starts_with;
use function strlen;
use function substr;

/**
 * The value behind a model's dependency on its database table: the columns the migrations and the
 * schema dumps give the table. A change that leaves the columns of a table as they were, such as a
 * comment, a new index or a migration of another table, re-analyses nothing.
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
    private const MISSING_TABLE = 'missing';

    private const PATH_SEPARATOR = "\x1F";

    /** @var array<string, array<string, SchemaTable>> */
    private array $tables = [];

    private string $workingDirectory;

    public function __construct(
        private MigrationHelper $migrationHelper,
        private SquashedMigrationHelper $squashedMigrationHelper,
        private MigrationCache $migrationCache,
        private FileHelper $fileHelper,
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

    /**
     * The tables the migrations and the schema dumps in these paths give.
     *
     * @param list<string> $migrationPaths
     * @param list<string> $schemaPaths
     *
     * @return array<string, SchemaTable>
     */
    public function getTables(array $migrationPaths, array $schemaPaths): array
    {
        $id = self::createKey('', $migrationPaths, $schemaPaths);

        if (array_key_exists($id, $this->tables)) {
            return $this->tables[$id];
        }

        $migrationFiles = $this->migrationHelper->findMigrationFiles(DirectoryResolver::resolve($migrationPaths, $this->fileHelper));
        $schemaFiles    = $this->squashedMigrationHelper->findSchemaFiles(DirectoryResolver::resolve($schemaPaths, $this->fileHelper));

        return $this->tables[$id] = $this->migrationCache->remember(
            $migrationFiles,
            $schemaFiles,
            // First the tables from the schema dumps, then the migrations change them further
            fn () => $this->migrationHelper->aggregateTables(
                $migrationFiles,
                $this->squashedMigrationHelper->tablesFromSchemaFiles($schemaFiles),
            ),
        );
    }

    public function getValue(string $key): string
    {
        [$table, $migrationPaths, $schemaPaths] = self::splitKey($key);

        $tables = $this->getTables($migrationPaths, $schemaPaths);

        if ($table === '') {
            ksort($tables);

            return hash('xxh128', serialize($tables));
        }

        if (! array_key_exists($table, $tables)) {
            return self::MISSING_TABLE;
        }

        return hash('xxh128', serialize($tables[$table]));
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
