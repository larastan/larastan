<?php

declare(strict_types=1);

namespace Larastan\Larastan\Properties;

/** @see https://github.com/psalm/psalm-plugin-laravel/blob/master/src/Handlers/Eloquent/Schema/SchemaTable.php */
final class SchemaTable
{
    /** @var array<string, SchemaColumn> */
    public array $columns = [];

    /**
     * The tables giving a foreignIdFor() column of this one its type, directly or through another table.
     *
     * @var array<string, true>
     */
    public array $references = [];

    public function __construct(public string $name)
    {
    }

    public function setColumn(SchemaColumn $column): void
    {
        $this->columns[$column->name] = $column;
    }

    public function addReference(string $tableName, SchemaTable|null $table): void
    {
        $this->references += [$tableName => true] + ($table->references ?? []);
    }

    public function renameColumn(string $oldName, string $newName): void
    {
        if (! isset($this->columns[$oldName])) {
            return;
        }

        $oldColumn = $this->columns[$oldName];

        unset($this->columns[$oldName]);

        $oldColumn->name = $newName;

        $this->columns[$newName] = $oldColumn;
    }

    public function dropColumn(string $columnName): void
    {
        unset($this->columns[$columnName]);
    }
}
