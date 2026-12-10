<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Support;

/**
 * What the analyst is told about one table: its visible columns and its keys.
 */
final readonly class TableSchema
{
    /**
     * @param  list<array{name: string, type: string, nullable: bool}>  $columns
     * @param  list<string>  $primaryKey
     * @param  list<array{columns: list<string>, references: string, on: list<string>}>  $foreignKeys
     * @param  list<string>  $unqueryable  Fields the table has but its query language cannot read.
     */
    public function __construct(
        public string $name,
        public array $columns,
        public array $primaryKey = [],
        public array $foreignKeys = [],
        public array $unqueryable = [],
    ) {}

    /**
     * @return list<string>
     */
    public function columnNames(): array
    {
        return array_map(fn (array $column): string => $column['name'], $this->columns);
    }

    /**
     * @return array{name: string, columns: list<array{name: string, type: string, nullable: bool}>, primary_key: list<string>, foreign_keys: list<array{columns: list<string>, references: string, on: list<string>}>, unqueryable: list<string>}
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'columns' => $this->columns,
            'primary_key' => $this->primaryKey,
            'foreign_keys' => $this->foreignKeys,
            'unqueryable' => $this->unqueryable,
        ];
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        /** @var array{name: string, columns: list<array{name: string, type: string, nullable: bool}>, primary_key: list<string>, foreign_keys: list<array{columns: list<string>, references: string, on: list<string>}>, unqueryable?: list<string>} $data */
        return new self($data['name'], $data['columns'], $data['primary_key'], $data['foreign_keys'], $data['unqueryable'] ?? []);
    }
}
