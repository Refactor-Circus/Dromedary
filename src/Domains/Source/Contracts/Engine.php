<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Contracts;

use DateTimeInterface;
use RefactorCircus\Dromedary\Domains\Source\Exceptions\QueryRejectedException;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Dromedary\Domains\Source\Support\TableSchema;

/**
 * How one kind of source is read: what it offers, which queries it accepts
 * and how one runs. A source's `driver` picks its engine. An engine is only
 * ever called by the schema reader and the query runner, so the limits and
 * the hidden-column filter they apply hold for every kind of source.
 */
interface Engine
{
    /**
     * The query language the analyst is told to write: "MySQL", "ES|QL".
     */
    public function language(Source $source): string;

    /**
     * What the analyst must know to write a query this engine accepts, with
     * the server version when it is known.
     */
    public function guidance(Source $source): string;

    /**
     * Read the source: every table name on it (lower-case, offered or not)
     * and the tables it offers, hidden columns already left out.
     *
     * @return array{all: list<string>, tables: list<TableSchema>}
     */
    public function introspect(Source $source): array;

    /**
     * The query as it will be executed, comments removed.
     *
     * @throws QueryRejectedException when the query is anything but a single read of what the source offers.
     */
    public function check(Source $source, string $query): string;

    /**
     * Run a statement `check()` returned, read-only, stopping at the timeout
     * and reading at most `$maxRows` rows.
     *
     * @param  array<string, DateTimeInterface>  $parameters  A value for each parameter `parameters()` found.
     * @return array{rows: list<array<string, mixed>>, truncated: bool, multi_valued?: list<string>}
     */
    public function execute(Source $source, string $statement, int $maxRows, int $timeoutMs, array $parameters = []): array;

    /**
     * Which of the time-range parameters, `from` and `to`, a statement
     * `check()` returned uses. They are bound, never written into the query.
     *
     * @return list<string>
     */
    public function parameters(string $statement): array;

    /**
     * Whether a result column carries a hidden column's name and must be
     * dropped, whatever the guard let through.
     */
    public function hidesResultColumn(Source $source, string $column): bool;

    /**
     * A query for a few rows of one offered table.
     *
     * @param  list<string>  $columns
     */
    public function sampleQuery(Source $source, string $table, array $columns, int $limit): string;

    /**
     * Whether the source can rank rows by how well they match some words.
     */
    public function searches(Source $source): bool;

    /**
     * A query for the rows of one offered table that best match the words,
     * best first, with their score.
     *
     * @param  list<string>  $fields  The columns to match the words against.
     * @param  list<string>  $columns  The columns to return.
     */
    public function searchQuery(Source $source, string $table, array $fields, array $columns, string $text, int $limit): string;

    /**
     * Whether a statement returns nothing but aggregates, so its result holds
     * no row of the source. Errs towards "no".
     */
    public function aggregateOnly(string $statement): bool;
}
