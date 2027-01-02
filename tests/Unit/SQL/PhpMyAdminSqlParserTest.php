<?php

declare(strict_types=1);

namespace Tests\Unit\SQL;

use Larastan\Larastan\Properties\Schema\MySqlDataTypeToPhpTypeConverter;
use Larastan\Larastan\SQL\PhpMyAdminSqlParser;
use Larastan\Larastan\SQL\SqlParser;
use Larastan\Larastan\SQL\SqlParserFailure;
use Larastan\Larastan\SQL\TableDefinition;
use PhpMyAdmin\SqlParser\Parser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function array_map;
use function class_exists;

final class PhpMyAdminSqlParserTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (class_exists(Parser::class)) {
            return;
        }

        $this->markTestSkipped('phpmyadmin/sql-parser is not installed.');
    }

    public function testItMapsCreateTableStatementsToTableDefinitions(): void
    {
        $parser = new PhpMyAdminSqlParser();

        $sql = <<<'SQL'
CREATE TABLE `accounts` (
    `id` INT NOT NULL,
    `name` VARCHAR(255)
);
SQL;

        $tables = $parser->parseTables($sql);

        $this->assertCount(1, $tables);
        $table = $tables[0];

        $this->assertSame('accounts', $table->name);
        $this->assertCount(2, $table->columns);

        $this->assertSame('id', $table->columns[0]->name);
        $this->assertSame('INT', $table->columns[0]->type);
        $this->assertFalse($table->columns[0]->nullable);

        $this->assertSame('name', $table->columns[1]->name);
        $this->assertSame('VARCHAR', $table->columns[1]->type);
        $this->assertTrue($table->columns[1]->nullable);
    }

    public function testItReadsTheValuesOfAnEnumColumn(): void
    {
        $sql = <<<'SQL'
CREATE TABLE `accounts` (
    `status` enum('active','don''t know','a,b','it\'s','') COLLATE utf8mb4_unicode_ci NOT NULL,
    `name` varchar(255) NOT NULL
);
SQL;

        $columns = (new PhpMyAdminSqlParser())->parseTables($sql)[0]->columns;

        $this->assertSame(['active', "don't know", 'a,b', "it's", ''], $columns[0]->values);
        $this->assertSame([], $columns[1]->values);
        $this->assertSame(
            "''|'a,b'|'active'|'don\\'t know'|'it\\'s'",
            (new MySqlDataTypeToPhpTypeConverter())->convert($columns[0]->type, $columns[0]->typeOptions, $columns[0]->values),
        );
    }

    public function testItWrapsParserExceptions(): void
    {
        $this->expectException(SqlParserFailure::class);

        $parser = new PhpMyAdminSqlParser();
        $parser->parseTables('NOT A VALID SQL');
    }

    /** @return iterable<string, array{string}> */
    public static function unparsableSchemas(): iterable
    {
        yield 'parser error' => ['NOT A VALID SQL'];
        yield 'lexer error' => ["CREATE TABLE `accounts` (`id` INT); SELECT 'unterminated;"];

        // The parser warns before it gives up, failOnWarning fails the test if the warning gets out
        yield 'parser error after a warning' => ['ALTER TABLE `accounts` SET (fillfactor = 90)'];
    }

    #[DataProvider('unparsableSchemas')]
    public function testItWrapsParserAndLexerExceptionsWithoutAFallback(string $sql): void
    {
        $this->expectException(SqlParserFailure::class);

        (new PhpMyAdminSqlParser())->parseTables($sql);
    }

    #[DataProvider('unparsableSchemas')]
    public function testItUsesTheFallbackForASchemaItCannotParse(string $sql): void
    {
        $fallback = $this->fallbackParser();

        $tables = (new PhpMyAdminSqlParser($fallback))->parseTables($sql);

        $this->assertSame(['from_fallback'], array_map(static fn (TableDefinition $table): string => $table->name, $tables));
        $this->assertSame([$sql], $fallback->parsedSchemas);
    }

    public function testItDoesNotUseTheFallbackForASchemaItCanParse(): void
    {
        $fallback = $this->fallbackParser();

        $tables = (new PhpMyAdminSqlParser($fallback))->parseTables('CREATE TABLE `accounts` (`id` INT NOT NULL);');

        $this->assertSame(['accounts'], array_map(static fn (TableDefinition $table): string => $table->name, $tables));
        $this->assertSame([], $fallback->parsedSchemas);
    }

    /** @return SqlParser&object{parsedSchemas: list<string>} */
    private function fallbackParser(): SqlParser
    {
        return new class implements SqlParser {
            /** @var list<string> */
            public array $parsedSchemas = [];

            /** @inheritDoc */
            public function parseTables(string $sql): array
            {
                $this->parsedSchemas[] = $sql;

                return [new TableDefinition('from_fallback', [])];
            }
        };
    }
}
