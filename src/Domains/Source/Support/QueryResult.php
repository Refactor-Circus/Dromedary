<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Support;

/**
 * The rows a read-only query returned, capped at the row limit.
 */
final readonly class QueryResult
{
    /**
     * @param  list<string>  $columns
     * @param  list<array<string, mixed>>  $rows
     * @param  list<string>  $multiValued  Columns where a cell holds several values, as a JSON list.
     * @param  int  $rowCount  Rows held here; the query had more when `truncated`.
     */
    public function __construct(
        public array $columns,
        public array $rows,
        public int $rowCount,
        public bool $truncated,
        public int $durationMs,
        public array $multiValued = [],
    ) {}
}
