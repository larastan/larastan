<?php

declare(strict_types=1);

namespace Larastan\Larastan\SQL;

use PhpMyAdmin\SqlParser\Components\CreateDefinition;
use PhpMyAdmin\SqlParser\Components\OptionsArray;
use PhpMyAdmin\SqlParser\Exceptions\LexerException;
use PhpMyAdmin\SqlParser\Exceptions\ParserException;
use PhpMyAdmin\SqlParser\Parser;
use PhpMyAdmin\SqlParser\Statements\CreateStatement;

use function is_array;
use function restore_error_handler;
use function set_error_handler;
use function str_replace;
use function stripcslashes;
use function strtolower;
use function substr;

use const E_NOTICE;
use const E_WARNING;

final class PhpMyAdminSqlParser implements SqlParser
{
    public function __construct(private readonly SqlParser|null $fallbackParser = null)
    {
    }

    /** @inheritDoc */
    public function parseTables(string $sql): array
    {
        // The parser can warn about SQL it does not understand, such as PostgreSQL storage parameters,
        // before it gives up. Migrations are also read before the application is booted, when the
        // result cache is restored, and nothing would keep the warning from being printed then.
        set_error_handler(static fn (): bool => true, E_WARNING | E_NOTICE);

        try {
            $parser = new Parser($sql, true);
        } catch (LexerException | ParserException $exception) {
            if ($this->fallbackParser !== null) {
                return $this->fallbackParser->parseTables($sql);
            }

            throw SqlParserFailure::create('Failed to parse SQL schema with phpmyadmin/sql-parser.', $exception);
        } finally {
            restore_error_handler();
        }

        $tables = [];

        foreach ($parser->statements as $statement) {
            if (! $statement instanceof CreateStatement || $statement->name?->table === null) {
                continue;
            }

            $tableName = $statement->name->table;

            if (! is_array($statement->fields)) {
                continue;
            }

            $columns = [];

            foreach ($statement->fields as $field) {
                if ($field->name === null || $field->type === null) {
                    continue;
                }

                $columns[] = new ColumnDefinition(
                    $field->name,
                    $field->type->name,
                    $this->convertTypeOptions($field->type->options),
                    $this->isNullable($field),
                    $field->type->name === 'ENUM' ? $this->decodeStringLiterals($field->type->parameters) : [],
                );
            }

            $tables[] = new TableDefinition($tableName, $columns);
        }

        return $tables;
    }

    private function isNullable(CreateDefinition $definition): bool
    {
        return ! $definition->options?->has('NOT NULL');
    }

    /**
     * The values of an ENUM are returned as written in the SQL, with quotes and escaping.
     *
     * @param array<int|string> $literals
     *
     * @return list<string>
     */
    private function decodeStringLiterals(array $literals): array
    {
        $values = [];

        foreach ($literals as $literal) {
            $literal  = (string) $literal;
            $quote    = substr($literal, 0, 1);
            $values[] = stripcslashes(str_replace($quote . $quote, $quote, substr($literal, 1, -1)));
        }

        return $values;
    }

    /** @return list<lowercase-string> */
    private function convertTypeOptions(OptionsArray $options): array
    {
        $result = [];

        foreach ($options->options as $option) {
            if (is_array($option)) {
                $result[] = strtolower($option['name']);
            } else {
                $result[] = strtolower($option);
            }
        }

        return $result;
    }
}
