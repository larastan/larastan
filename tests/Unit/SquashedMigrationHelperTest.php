<?php

declare(strict_types=1);

namespace Tests\Unit;

use Larastan\Larastan\Properties\Schema\MySqlDataTypeToPhpTypeConverter;
use Larastan\Larastan\Properties\SchemaColumn;
use Larastan\Larastan\Properties\SchemaTable;
use Larastan\Larastan\Properties\SquashedMigrationHelper;
use PHPStan\File\FileHelper;
use PHPStan\Testing\PHPStanTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestConfig;

use function array_keys;
use function array_map;
use function database_path;

#[CoversClass(SquashedMigrationHelper::class)]
final class SquashedMigrationHelperTest extends PHPStanTestCase
{
    #[Test]
    public function it_can_parse_schema_dump_for_a_basic_schema(): void
    {
        $schemaParser = new SquashedMigrationHelper(
            [__DIR__ . '/data/schema/basic_schema'],
            self::getContainer()->getByType(FileHelper::class),
            new MySqlDataTypeToPhpTypeConverter(),
            self::getContainer()->getService('sqlParser'),
            false,
        );

        $tables = $schemaParser->initializeTables();

        $this->assertCount(1, $tables);
        $this->assertArrayHasKey('accounts', $tables);
        $this->assertCount(12, $tables['accounts']->columns);
        $this->assertSame(['id', 'name', 'active', 'description', 'notes', 'profile_text', 'balance', 'label', 'enum_status', 'founded_in', 'created_at', 'updated_at'], array_keys($tables['accounts']->columns));
        $this->assertSame('non-negative-int', $tables['accounts']->columns['id']->readableType);
        $this->assertSame('string', $tables['accounts']->columns['name']->readableType);
        $this->assertSame(false, $tables['accounts']->columns['name']->nullable);
        $this->assertSame('string', $tables['accounts']->columns['active']->readableType);
        $this->assertSame(false, $tables['accounts']->columns['active']->nullable);
        $this->assertSame('string', $tables['accounts']->columns['description']->readableType);
        $this->assertSame(true, $tables['accounts']->columns['description']->nullable);
        $this->assertSame('string', $tables['accounts']->columns['notes']->readableType);
        $this->assertSame(true, $tables['accounts']->columns['notes']->nullable);
        $this->assertSame('string', $tables['accounts']->columns['profile_text']->readableType);
        $this->assertSame(false, $tables['accounts']->columns['profile_text']->nullable);
        $this->assertSame("'a very long string that exceeds the ConstantStringType DESCRIBE_LIMIT'|'active'|'don\'t know'|'inactive'", $tables['accounts']->columns['enum_status']->readableType);
        $this->assertSame(true, $tables['accounts']->columns['balance']->nullable);
        $this->assertSame(true, $tables['accounts']->columns['label']->nullable);
        $this->assertSame(false, $tables['accounts']->columns['enum_status']->nullable);
        $this->assertSame('int|numeric-string', $tables['accounts']->columns['founded_in']->readableType);
        $this->assertSame('string', $tables['accounts']->columns['created_at']->readableType);
        $this->assertSame(true, $tables['accounts']->columns['created_at']->nullable);
        $this->assertSame('string', $tables['accounts']->columns['updated_at']->readableType);
        $this->assertSame(true, $tables['accounts']->columns['updated_at']->nullable);
    }

    #[Test]
    public function it_will_ignore_if_table_already_exists_in_parsed_tables_array(): void
    {
        $schemaParser = new SquashedMigrationHelper(
            [__DIR__ . '/data/schema/multiple_schemas_for_same_table'],
            self::getContainer()->getByType(FileHelper::class),
            new MySqlDataTypeToPhpTypeConverter(),
            self::getContainer()->getService('sqlParser'),
            false,
        );

        $tables = $schemaParser->initializeTables();

        $this->assertCount(1, $tables);
        $this->assertArrayHasKey('accounts', $tables);
        $this->assertCount(6, $tables['accounts']->columns);
        $this->assertSame(['id', 'name', 'active', 'description', 'created_at', 'updated_at'], array_keys($tables['accounts']->columns));
        $this->assertSame('non-negative-int', $tables['accounts']->columns['id']->readableType);
        $this->assertSame('string', $tables['accounts']->columns['name']->readableType);
        $this->assertSame('string', $tables['accounts']->columns['active']->readableType);
        $this->assertSame('string', $tables['accounts']->columns['description']->readableType);
        $this->assertSame('string', $tables['accounts']->columns['created_at']->readableType);
        $this->assertSame('string', $tables['accounts']->columns['updated_at']->readableType);
    }

    #[Test]
    public function it_can_find_schemas_with_sql_suffix(): void
    {
        $schemaParser = new SquashedMigrationHelper(
            [__DIR__ . '/data/schema/basic_schema_with_sql_extension'],
            self::getContainer()->getByType(FileHelper::class),
            new MySqlDataTypeToPhpTypeConverter(),
            self::getContainer()->getService('sqlParser'),
            false,
        );

        $tables = $schemaParser->initializeTables();

        $this->assertCount(1, $tables);
        $this->assertArrayHasKey('accounts', $tables);
        $this->assertCount(6, $tables['accounts']->columns);
        $this->assertSame(['id', 'name', 'active', 'description', 'created_at', 'updated_at'], array_keys($tables['accounts']->columns));
        $this->assertSame('non-negative-int', $tables['accounts']->columns['id']->readableType);
        $this->assertSame('string', $tables['accounts']->columns['name']->readableType);
        $this->assertSame('string', $tables['accounts']->columns['active']->readableType);
        $this->assertSame('string', $tables['accounts']->columns['description']->readableType);
        $this->assertSame('string', $tables['accounts']->columns['created_at']->readableType);
        $this->assertSame('string', $tables['accounts']->columns['updated_at']->readableType);
    }

    #[Test]
    public function it_can_find_schemas_with_different_extensions(): void
    {
        $schemaParser = new SquashedMigrationHelper(
            [__DIR__ . '/data/schema/multiple_schemas_with_different_extensions'],
            self::getContainer()->getByType(FileHelper::class),
            new MySqlDataTypeToPhpTypeConverter(),
            self::getContainer()->getService('sqlParser'),
            false,
        );

        $tables = $schemaParser->initializeTables();

        $this->assertCount(2, $tables);
        $this->assertArrayHasKey('accounts', $tables);
        $this->assertCount(6, $tables['accounts']->columns);
        $this->assertSame(['id', 'name', 'active', 'description', 'created_at', 'updated_at'], array_keys($tables['accounts']->columns));
        $this->assertSame('non-negative-int', $tables['accounts']->columns['id']->readableType);
        $this->assertSame('string', $tables['accounts']->columns['name']->readableType);
        $this->assertSame('string', $tables['accounts']->columns['active']->readableType);
        $this->assertSame('string', $tables['accounts']->columns['description']->readableType);
        $this->assertSame('string', $tables['accounts']->columns['created_at']->readableType);
        $this->assertSame('string', $tables['accounts']->columns['updated_at']->readableType);
        $this->assertArrayHasKey('users', $tables);
        $this->assertCount(6, $tables['users']->columns);
        $this->assertSame(['id', 'name', 'active', 'description', 'created_at', 'updated_at'], array_keys($tables['users']->columns));
        $this->assertSame('non-negative-int', $tables['users']->columns['id']->readableType);
        $this->assertSame('string', $tables['users']->columns['name']->readableType);
        $this->assertSame('string', $tables['users']->columns['active']->readableType);
        $this->assertSame('string', $tables['users']->columns['description']->readableType);
        $this->assertSame('string', $tables['users']->columns['created_at']->readableType);
        $this->assertSame('string', $tables['users']->columns['updated_at']->readableType);
    }

    #[Test]
    public function it_can_parse_a_postgres_schema_dump(): void
    {
        $tables = $this->createHelper([__DIR__ . '/data/schema/postgres_schema'])->initializeTables();

        $this->assertSame(['settings', 'samples'], array_keys($tables));
        $this->assertSame([
            'id' => 'int',
            'key' => 'string',
            'index' => 'int',
            'value' => 'string',
            'order' => 'int',
        ], $this->describeColumns($tables['settings']));
        $this->assertSame([
            'id' => 'int',
            'uuid' => 'string',
            'country' => 'string',
            'name' => 'string',
            'nickname' => 'string|null',
            'label' => 'string',
            'active' => 'bool',
            'price' => 'float',
            'ratio' => 'float|null',
            'ip' => 'string|null',
            'network' => 'string',
            'mac' => 'string',
            'data' => 'mixed',
            'mood' => 'mixed',
            'embedding' => 'mixed|null',
            'numbers' => 'string',
            'search' => 'mixed',
            'has_nickname' => 'bool|null',
            'expires_at' => 'string',
            'created_at' => 'string|null',
        ], $this->describeColumns($tables['samples']));
    }

    #[Test]
    public function it_can_parse_a_sqlite_schema_dump(): void
    {
        $tables = $this->createHelper([__DIR__ . '/data/schema/sqlite_schema'])->initializeTables();

        $this->assertSame(['migrations', 'samples'], array_keys($tables));
        $this->assertSame([
            'id' => 'int',
            'key' => 'string',
            'status' => 'string',
            'nickname' => 'string|null',
            'active' => 'int',
            'price' => 'float',
            'notes' => 'string',
            'created_at' => 'string|null',
        ], $this->describeColumns($tables['samples']));
    }

    #[Test]
    public function it_can_disable_schema_scanning(): void
    {
        $schemaParser = new SquashedMigrationHelper(
            [__DIR__ . '/data/schema/multiple_schemas_with_different_extensions'],
            self::getContainer()->getByType(FileHelper::class),
            new MySqlDataTypeToPhpTypeConverter(),
            self::getContainer()->getService('sqlParser'),
            true,
        );

        $tables = $schemaParser->initializeTables();

        $this->assertSame([], $tables);
    }

    #[Test]
    public function it_lists_the_default_schema_files_before_the_tables_are_initialized(): void
    {
        $schemaParser = $this->createHelper([]);

        $this->assertSame([database_path('schema')], $schemaParser->getSchemaDirectories());
        $this->assertNotSame([], $schemaParser->getSchemaFiles());
    }

    #[Test]
    public function it_keeps_a_schema_directory_that_does_not_exist(): void
    {
        $fileHelper = self::getContainer()->getByType(FileHelper::class);

        $this->assertSame(
            [$fileHelper->absolutizePath(__DIR__ . '/data/schema/missing')],
            $this->createHelper([__DIR__ . '/data/schema/missing'])->getSchemaDirectories(),
        );
        $this->assertSame([], $this->createHelper([__DIR__ . '/data/schema/missing'])->getSchemaFiles());
    }

    #[Test]
    public function it_has_no_schema_directories_when_the_schema_scan_is_disabled(): void
    {
        $this->assertSame([], $this->createHelper([__DIR__ . '/data/schema/basic_schema'], true)->getSchemaDirectories());
    }

    /** @return array<string, string> */
    private function describeColumns(SchemaTable $table): array
    {
        return array_map(
            static fn (SchemaColumn $column): string => $column->readableType . ($column->nullable ? '|null' : ''),
            $table->columns,
        );
    }

    /** @param string[] $schemaPaths */
    private function createHelper(array $schemaPaths, bool $disableSchemaScan = false): SquashedMigrationHelper
    {
        return new SquashedMigrationHelper(
            $schemaPaths,
            self::getContainer()->getByType(FileHelper::class),
            new MySqlDataTypeToPhpTypeConverter(),
            self::getContainer()->getService('sqlParser'),
            $disableSchemaScan,
        );
    }

    /** @return string[] */
    public static function getAdditionalConfigFiles(): array
    {
        return [TestConfig::DEFAULT];
    }
}
