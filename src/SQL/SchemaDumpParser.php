<?php

declare(strict_types=1);

namespace Larastan\Larastan\SQL;

use iamcal\SQLParser;
use iamcal\SQLParserSyntaxException;

use function array_slice;
use function in_array;
use function is_numeric;
use function preg_match;
use function str_starts_with;
use function strtolower;
use function strtoupper;

/**
 * Reads the column definitions of PostgreSQL and SQLite dumps that iamcal/sql-parser,
 * which only knows the MySQL dialect, rejects or takes for an index.
 */
final class SchemaDumpParser extends SQLParser
{
    /**
     * @param list<string>               $tokens
     * @param list<array<string, mixed>> $fields
     * @param list<array<string, mixed>> $indexes
     */
    public function parse_field_or_key(&$tokens, &$fields, &$indexes): void // @phpcs:ignore
    {
        if (! $this->isColumnNamedLikeAnIndex($tokens)) {
            parent::parse_field_or_key($tokens, $fields, $indexes);

            return;
        }

        // The lexer turns these two names into upper case.
        $tokens[0] = strtolower($tokens[0]);
        $fields[]  = $this->parse_field($tokens);
    }

    /**
     * One column of an unknown type would otherwise discard every table of the dump.
     *
     * @param list<string> $tokens
     *
     * @return array<string, mixed>
     */
    public function parse_field($tokens): array // @phpcs:ignore
    {
        try {
            $field = parent::parse_field($tokens);
        } catch (SQLParserSyntaxException) {
            return [
                'name' => $this->decode_identifier($tokens[0]),
                'type' => strtoupper($tokens[1] ?? ''),
                'more' => array_slice($tokens, 2),
            ];
        }

        // PDO returns a PostgreSQL array such as integer[] as a string: "{1,2}".
        if (($field['more'][0] ?? null) === '[') {
            $field['type'] = 'TEXT';
        }

        return $field;
    }

    /**
     * KEY and INDEX are not reserved in PostgreSQL, so pg_dump does not quote columns with these names:
     * `key character varying(255)` is a column, `KEY name (column)` and `KEY (column)` are indexes.
     *
     * @param list<string> $tokens
     */
    private function isColumnNamedLikeAnIndex(array $tokens): bool
    {
        $type = $tokens[1] ?? '';
        $next = $tokens[2] ?? '';

        return in_array($tokens[0], ['KEY', 'INDEX'], true)
            && preg_match('/^[a-z]/i', $type) === 1
            && ! str_starts_with($type, 'USING ')
            && ! str_starts_with($next, 'USING ')
            && ($next !== '(' || is_numeric($tokens[3] ?? ''));
    }
}
