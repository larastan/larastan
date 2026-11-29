<?php

declare(strict_types=1);

namespace Tests\Unit\SQL;

use Larastan\Larastan\SQL\IamcalSqlParser;
use Larastan\Larastan\SQL\SqlParserFailure;
use Larastan\Larastan\SQL\TableDefinition;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function array_map;

final class IamcalSqlParserTest extends TestCase
{
    public function testItKeepsTheOtherTablesWhenOneStatementCannotBeParsed(): void
    {
        $sql = <<<'SQL'
CREATE TABLE `accounts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB;

CREATE TABLE `ai_knowledge_chunks` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `embedding` vector(1536) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB;

CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB;

INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1)
SQL;

        $tables = (new IamcalSqlParser())->parseTables($sql);

        $this->assertSame(['accounts', 'users'], array_map(static fn (TableDefinition $table): string => $table->name, $tables));

        $this->assertSame('name', $tables[0]->columns[1]->name);
        $this->assertTrue($tables[0]->columns[1]->nullable);

        $this->assertSame('email', $tables[1]->columns[1]->name);
        $this->assertSame('VARCHAR', $tables[1]->columns[1]->type);
        $this->assertFalse($tables[1]->columns[1]->nullable);
    }

    public function testALaterDefinitionOfATableReplacesAnEarlierOneWhenOneStatementCannotBeParsed(): void
    {
        $sql = <<<'SQL'
CREATE TABLE `accounts` (`id` INT NOT NULL);
ALTER TABLE `accounts` ALTER COLUMN `id` DROP DEFAULT;
CREATE TABLE `ai_knowledge_chunks` (`embedding` vector(1536) NOT NULL);
CREATE TABLE `accounts` (`id` INT NOT NULL, `name` VARCHAR(255));
SQL;

        $tables = (new IamcalSqlParser())->parseTables($sql);

        $this->assertCount(1, $tables);
        $this->assertSame('accounts', $tables[0]->name);
        $this->assertCount(2, $tables[0]->columns);
    }

    /** @return iterable<string, array{string}> */
    public static function unparsableSchemas(): iterable
    {
        yield 'unsupported column type' => ['CREATE TABLE `ai_knowledge_chunks` (`embedding` vector(1536) NOT NULL);'];
        yield 'lexer error' => ["CREATE TABLE `accounts` (`id` INT); SELECT 'unterminated;"];
    }

    #[DataProvider('unparsableSchemas')]
    public function testItThrowsWhenNoTableCanBeParsed(string $sql): void
    {
        $this->expectException(SqlParserFailure::class);

        (new IamcalSqlParser())->parseTables($sql);
    }
}
