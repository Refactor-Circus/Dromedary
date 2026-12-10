<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Contracts;

use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Dromedary\Domains\Source\Support\TableSchema;

/**
 * Reads what a source offers: its tables, and each table's visible columns
 * and keys. Hidden tables and columns never leave a reader.
 */
interface SchemaReader
{
    /**
     * The tables the source offers, by name.
     *
     * @return array<string, TableSchema>
     */
    public function tables(Source $source): array;

    /**
     * Every table name on the source's connection, offered or not, lower-case.
     *
     * @return list<string>
     */
    public function allTableNames(Source $source): array;

    /**
     * One offered table; a validation error keyed `table` otherwise.
     */
    public function describe(Source $source, string $table): TableSchema;

    /**
     * Read the schema again the next time it is asked for.
     */
    public function forget(Source $source): void;
}
