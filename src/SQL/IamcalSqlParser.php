<?php

declare(strict_types=1);

namespace Larastan\Larastan\SQL;

use iamcal\SQLParser as VendorIamcalSqlParser;
use iamcal\SQLParserSyntaxException;
use PHPStan\DependencyInjection\NonAutowiredService;

use function array_key_exists;
use function array_replace;
use function array_slice;
use function count;
use function is_array;
use function is_string;

#[NonAutowiredService(name: 'iamcalSqlParser')]
final class IamcalSqlParser implements SqlParser
{
    /** @inheritDoc */
    public function parseTables(string $sql): array
    {
        $parser                      = new VendorIamcalSqlParser();
        $parser->throw_on_bad_syntax = true; // @phpcs:ignore

        $failure = null;

        try {
            $tableDefinitions = $parser->parse($sql);
        } catch (SQLParserSyntaxException $exception) {
            $failure          = $exception;
            $tableDefinitions = $this->parseStatementsSeparately($parser, $sql);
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

        if ($tables === [] && $failure !== null) {
            throw SqlParserFailure::create('Failed to parse SQL schema with iamcal/sql-parser.', $failure);
        }

        return $tables;
    }

    /**
     * Walks the statements one by one, so that a statement the parser does not
     * support (e.g. an unknown column type) only drops its own table instead of
     * every table of the schema.
     *
     * Reuses the tokens of the failed parse() call. They are empty when the
     * lexer itself failed, in which case nothing can be recovered.
     *
     * @return array<array-key, mixed>
     */
    private function parseStatementsSeparately(VendorIamcalSqlParser $parser, string $sql): array
    {
        $tokens    = $parser->tokens;
        $sourceMap = $parser->source_map; // @phpcs:ignore
        $count     = count($tokens);
        $tables    = [];
        $start     = 0;

        for ($i = 0; $i < $count; $i++) {
            if ($tokens[$i] !== ';' && $i < $count - 1) {
                continue;
            }

            $length = $i - $start + 1;

            try {
                $result = $parser->walk(
                    array_slice($tokens, $start, $length),
                    $sql,
                    array_slice($sourceMap, $start, $length),
                );

                // Later definitions of a table replace earlier ones, as in parse().
                $tables = array_replace($tables, $result['tables']);
            } catch (SQLParserSyntaxException) {
                // Skip the statement the parser does not support.
            }

            $start = $i + 1;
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
        // MySQL columns are nullable unless NOT NULL is present; SHOW CREATE TABLE
        // omits the NULL keyword for nullable columns, so the parser sets no flag.
        return $field['null'] ?? true;
    }
}
