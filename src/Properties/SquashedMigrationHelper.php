<?php

declare(strict_types=1);

namespace Larastan\Larastan\Properties;

use Larastan\Larastan\Properties\Schema\MySqlDataTypeToPhpTypeConverter;
use Larastan\Larastan\SQL\SqlParser;
use Larastan\Larastan\SQL\SqlParserFailure;
use Larastan\Larastan\Support\RecursiveDirectoryIterator;
use PHPStan\DependencyInjection\AutowiredParameter;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\File\FileHelper;
use RecursiveIteratorIterator;
use RegexIterator;
use SplFileInfo;

use function array_key_exists;
use function database_path;
use function file_get_contents;
use function is_dir;
use function iterator_to_array;
use function ksort;

#[AutowiredService]
final class SquashedMigrationHelper
{
    /** @param  string[] $schemaPaths */
    public function __construct(
        #[AutowiredParameter(ref: '%squashedMigrationsPath%')]
        private array $schemaPaths,
        private readonly FileHelper $fileHelper,
        private readonly MySqlDataTypeToPhpTypeConverter $converter,
        private readonly SqlParser $sqlParser,
        #[AutowiredParameter]
        private readonly bool $disableSchemaScan,
    ) {
    }

    /** @return SchemaTable[] */
    public function initializeTables(): array
    {
        return $this->tablesFromSchemaFiles($this->getSchemaFiles());
    }

    /**
     * The tables the schema dumps in $filesArray create, in the order of their paths.
     *
     * @param SplFileInfo[] $filesArray
     *
     * @return array<string, SchemaTable>
     */
    public function tablesFromSchemaFiles(array $filesArray): array
    {
        if ($filesArray === []) {
            return [];
        }

        ksort($filesArray);

        /** @var array<string, SchemaTable> $tables */
        $tables = [];

        foreach ($filesArray as $file) {
            $fileContents = file_get_contents($file->getPathname());

            if ($fileContents === false) {
                continue;
            }

            try {
                $tableDefinitions = $this->sqlParser->parseTables($fileContents);
            } catch (SqlParserFailure) {
                // TODO: re-throw the exception with a clear message?
                continue;
            }

            foreach ($tableDefinitions as $definition) {
                if (array_key_exists($definition->name, $tables)) {
                    continue;
                }

                $table = new SchemaTable($definition->name);

                foreach ($definition->columns as $column) {
                    $table->setColumn(new SchemaColumn(
                        $column->name,
                        $this->converter->convert($column->type, $column->typeOptions, $column->values),
                        $column->nullable,
                    ));
                }

                $tables[$definition->name] = $table;
            }
        }

        return $tables;
    }

    /** @return SplFileInfo[] */
    public function getSchemaFiles(): array
    {
        return $this->findSchemaFiles($this->getSchemaDirectories());
    }

    /**
     * @param list<string> $directories
     *
     * @return SplFileInfo[]
     */
    public function findSchemaFiles(array $directories): array
    {
        /** @var SplFileInfo[] $schemaFiles */
        $schemaFiles = [];

        foreach ($directories as $directory) {
            if (! is_dir($directory)) {
                continue;
            }

            $schemaFiles += iterator_to_array(
                new RegexIterator(
                    new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory)),
                    '/\.dump|\.sql/i',
                ),
            );
        }

        return $schemaFiles;
    }

    /**
     * The directories scanned for schema dumps, see DirectoryResolver::resolve().
     *
     * @return list<string>
     */
    public function getSchemaDirectories(): array
    {
        return DirectoryResolver::resolve($this->getSchemaPaths(), $this->fileHelper);
    }

    /**
     * The configured schema dump paths, or the application's schema directory, as absolute paths.
     *
     * @return list<string>
     */
    public function getSchemaPaths(): array
    {
        if ($this->disableSchemaScan) {
            return [];
        }

        if ($this->schemaPaths === []) {
            $this->schemaPaths = [database_path('schema')];
        }

        return DirectoryResolver::absolutize($this->schemaPaths, $this->fileHelper);
    }
}
