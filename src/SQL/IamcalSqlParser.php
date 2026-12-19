<?php

declare(strict_types=1);

namespace Larastan\Larastan\SQL;

use iamcal\SQLParserSyntaxException;
use PHPStan\DependencyInjection\NonAutowiredService;

use function array_key_exists;
use function is_array;
use function is_string;
use function max;

#[NonAutowiredService(name: 'iamcalSqlParser')]
final class IamcalSqlParser implements SqlParser
{
    /** @inheritDoc */
    public function parseTables(string $sql): array
    {
        $parser                      = new SchemaDumpParser();
        $parser->throw_on_bad_syntax = true; // @phpcs:ignore

        try {
            $tableDefinitions = $parser->parse($sql);
        } catch (SQLParserSyntaxException $exception) {
            throw SqlParserFailure::create('Failed to parse SQL schema with iamcal/sql-parser.', $exception);
        }

        $tables = [];

        foreach ($tableDefinitions as $definition) {
            $tableName = $definition['name'] ?? null;

            if (! is_string($tableName)) {
                continue;
            }

            $fields = $definition['fields'] ?? null;

            if (! is_array($fields)) {
                continue;
            }

            $columns = [];

            foreach ($fields as $field) {
                $fieldName = $field['name'] ?? null;

                if (! is_string($fieldName)) {
                    continue;
                }

                $fieldType = $field['type'] ?? null;

                if (! is_string($fieldType)) {
                    continue;
                }

                $columns[] = new ColumnDefinition(
                    $fieldName,
                    $fieldType,
                    $this->resolveTypeOptions($field),
                    $this->resolveNullable($field),
                    $field['values'] ?? [],
                );
            }

            $tables[] = new TableDefinition($tableName, $columns);
        }

        return $tables;
    }

    /**
     * @param array<string, mixed> $field
     *
     * @return list<lowercase-string>
     */
    private function resolveTypeOptions(array $field): array
    {
        $result = [];

        if (array_key_exists('unsigned', $field) && $field['unsigned']) {
            $result[] = 'unsigned';
        }

        return $result;
    }

    /** @param array<string, mixed> $field */
    private function resolveNullable(array $field): bool
    {
        if (array_key_exists('null', $field)) {
            return $field['null'];
        }

        // The parser looks for NOT NULL only right after the type. PostgreSQL and SQLite
        // dumps write it after DEFAULT, CHECK or PRIMARY KEY. The opening parenthesis of
        // a DEFAULT expression is already consumed, so the depth cannot go below zero.
        $depth = 0;

        foreach ($field['more'] ?? [] as $token) {
            if ($token === '(') {
                $depth++;
            } elseif ($token === ')') {
                $depth = max(0, $depth - 1);
            } elseif ($token === 'NOT NULL' && $depth === 0) {
                return false;
            }
        }

        // Columns are nullable unless NOT NULL is present; SHOW CREATE TABLE
        // omits the NULL keyword for nullable columns, so the parser sets no flag.
        return true;
    }
}
