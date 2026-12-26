<?php

declare(strict_types=1);

namespace Larastan\Larastan\Properties;

use Larastan\Larastan\SQL\SqlParser;
use Larastan\Larastan\Support\RecursiveDirectoryIterator;
use PHPStan\DependencyInjection\AutowiredParameter;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\File\FileHelper;
use PHPStan\Parser\Parser;
use PHPStan\Parser\ParserErrorsException;
use PHPStan\Reflection\InitializerExprTypeResolver;
use PHPStan\Reflection\ReflectionProvider;
use RecursiveIteratorIterator;
use RegexIterator;
use SplFileInfo;

use function count;
use function database_path;
use function is_dir;
use function iterator_to_array;
use function uasort;

#[AutowiredService]
class MigrationHelper
{
    public function __construct(
        #[AutowiredParameter(ref: '@migrationsParser')]
        private Parser $parser,
        /** @var string[] */
        #[AutowiredParameter(ref: '%databaseMigrationsPath%')]
        private array $databaseMigrationPath,
        private FileHelper $fileHelper,
        #[AutowiredParameter]
        private bool $disableMigrationScan,
        #[AutowiredParameter(ref: '@reflectionProvider')]
        private ReflectionProvider $reflectionProvider,
        private InitializerExprTypeResolver $initializerExprTypeResolver,
        #[AutowiredParameter(ref: '@sqlParser')]
        private SqlParser $sqlParser,
    ) {
    }

    /**
     * @param array<string, SchemaTable> $tables
     *
     * @return array<string, SchemaTable>
     */
    public function initializeTables(array $tables = []): array
    {
        if ($this->disableMigrationScan) {
            return $tables;
        }

        return $this->aggregateTables($this->getMigrationFiles(), $tables);
    }

    /**
     * Applies the migrations in $files, in the order of their file names, to $tables.
     *
     * @param SplFileInfo[]              $files
     * @param array<string, SchemaTable> $tables
     *
     * @return array<string, SchemaTable>
     */
    public function aggregateTables(array $files, array $tables = []): array
    {
        if (empty($files)) {
            return $tables;
        }

        $schemaAggregator = new SchemaAggregator(
            $this->reflectionProvider,
            $this->initializerExprTypeResolver,
            $this->sqlParser,
            $tables,
        );

        uasort($files, static function (SplFileInfo $a, SplFileInfo $b) {
            return $a->getFilename() <=> $b->getFilename();
        });

        foreach ($files as $file) {
            try {
                $schemaAggregator->addStatements($this->parser->parseFile($file->getPathname()));
            } catch (ParserErrorsException) {
                continue;
            }
        }

        return $schemaAggregator->tables;
    }

    /** @return SplFileInfo[] */
    public function getMigrationFiles(): array
    {
        return $this->findMigrationFiles($this->getMigrationDirectories());
    }

    /**
     * @param list<string> $directories
     *
     * @return SplFileInfo[]
     */
    public function findMigrationFiles(array $directories): array
    {
        /** @var SplFileInfo[] $migrationFiles */
        $migrationFiles = [];

        foreach ($directories as $directory) {
            if (! is_dir($directory)) {
                continue;
            }

            $migrationFiles += iterator_to_array(
                new RegexIterator(
                    new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory)),
                    '/\.php$/i',
                ),
            );
        }

        return $migrationFiles;
    }

    /**
     * The directories scanned for migrations, see DirectoryResolver::resolve().
     *
     * @return list<string>
     */
    public function getMigrationDirectories(): array
    {
        return DirectoryResolver::resolve($this->getMigrationPaths(), $this->fileHelper);
    }

    /**
     * The configured migration paths, or the application's migrations directory, as absolute paths.
     * Globs are kept, so that a directory starting to match one is found.
     *
     * @return list<string>
     */
    public function getMigrationPaths(): array
    {
        if ($this->disableMigrationScan) {
            return [];
        }

        if (count($this->databaseMigrationPath) === 0) {
            $this->databaseMigrationPath = [database_path('migrations')];
        }

        return DirectoryResolver::absolutize($this->databaseMigrationPath, $this->fileHelper);
    }
}
