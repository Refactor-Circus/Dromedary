<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Engines;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Container\Container;
use RefactorCircus\Dromedary\Domains\Source\Contracts\Engine;
use RefactorCircus\Dromedary\Domains\Source\Contracts\SearchClient;
use RefactorCircus\Dromedary\Domains\Source\Exceptions\SourceException;
use RefactorCircus\Dromedary\Domains\Source\Exceptions\UnsupportedDriverException;
use RefactorCircus\Dromedary\Domains\Source\Services\EsqlGuard;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Dromedary\Domains\Source\Support\TableSchema;

/**
 * Reads Elasticsearch with ES|QL, which returns rows and columns and cannot
 * write. Each entry of the source's `only` (an index, an alias, a data
 * stream or a pattern) is one table; its columns are its mapped fields.
 */
final class ElasticsearchEngine implements Engine
{
    /**
     * Aggregates whose result is a figure, not a value taken from a document.
     */
    private const string AGGREGATE = '/^(?:`?[\w.@]+`?\s*=\s*)?(?:count|count_distinct|sum|avg|min|max|median|percentile)\s*\([^()]*\)$/i';

    public function __construct(
        private readonly Container $container,
        private readonly EsqlGuard $guard,
    ) {}

    public function language(Source $source): string
    {
        return 'ES|QL';
    }

    public function guidance(Source $source): string
    {
        return <<<'TEXT'
        Write ES|QL for Elasticsearch, not SQL. Every query is one pipeline that starts with FROM and a table name exactly as list-tables spells it (a table here is an index, an alias or an index pattern).
        - Commands are joined with pipes: FROM orders | WHERE status == "paid" | STATS total = SUM(amount) BY customer_id | SORT total DESC | LIMIT 10
        - You may use WHERE, EVAL, STATS ... BY, SORT, LIMIT, KEEP, DROP, RENAME, DISSECT, GROK, MV_EXPAND, SAMPLE, CHANGE_POINT and LOOKUP JOIN. There are no subqueries and no other joins.
        - Equality is ==. Strings take double quotes. A field name with unusual characters takes backticks.
        - Count with STATS n = COUNT(*). Bucket time with DATE_TRUNC(1 month, field) or BUCKET(field, 1 day).
        - To find the rows that best match some words, use search-text. In a query of your own, MATCH(field, "words") filters; it ranks only with FROM table METADATA _score ... | SORT _score DESC.
        - A field may hold several values in one row; such a cell comes back as a JSON list. Before you group by, chart or count such a field, give each value its own row with MV_EXPAND field, or reduce it with MV_COUNT, MV_FIRST or MV_CONCAT.
        - Fields that describe-table lists as unqueryable are nested; ES|QL cannot read them. Say so when a question needs one.
        - When a question is about a period (last month, this year, recently), do not write the dates into the query. Compare the date field to the parameters ?from and ?to (`placed_at >= TO_DATETIME(?from) AND placed_at < TO_DATETIME(?to)`; ?to is exclusive) and pass `range` with the period. The person can then look at the same chart for another period.
        - Without a LIMIT a query returns at most 1,000 rows.
        TEXT;
    }

    public function introspect(Source $source): array
    {
        if ($source->only === []) {
            throw SourceException::withoutIndices($source->key);
        }

        $client = $this->client($source);
        $tables = [];

        foreach ($source->only as $index) {
            if (in_array($index, $source->except, true)) {
                continue;
            }

            $fields = $client->fields($source->connection, $index);
            $nested = $this->nested($fields);
            $columns = [];

            foreach ($fields as $field => $types) {
                $field = (string) $field;

                // ES|QL returns nothing for a nested field or anything under
                // it, so offering one would only earn the analyst an error.
                if ($this->structural($types) || $this->under($field, $nested) || EsqlGuard::hides($source, $field)) {
                    continue;
                }

                $columns[] = ['name' => $field, 'type' => implode('|', array_map(strval(...), array_keys($types))), 'nullable' => true];
            }

            usort($columns, fn (array $a, array $b): int => $a['name'] <=> $b['name']);

            $tables[] = new TableSchema($index, $columns, unqueryable: array_values(array_filter($nested, fn (string $field): bool => ! EsqlGuard::hides($source, $field))));
        }

        return ['all' => $source->only, 'tables' => $tables];
    }

    public function check(Source $source, string $query): string
    {
        return $this->guard->check($source, $query);
    }

    public function execute(Source $source, string $statement, int $maxRows, int $timeoutMs, array $parameters = []): array
    {
        $params = [];

        foreach ($parameters as $name => $value) {
            $params[$name] = CarbonImmutable::instance($value)->utc()->format('Y-m-d\\TH:i:s\\Z');
        }

        // ES|QL keeps the smallest LIMIT, so this caps the query whatever
        // limit it set itself; one row more tells whether it was cut.
        $result = $this->client($source)->esql($source->connection, $statement."\n| LIMIT ".($maxRows + 1), $timeoutMs, $params);

        $rows = [];
        $multiValued = [];

        foreach ($result['values'] as $values) {
            $row = [];

            foreach ($result['columns'] as $position => $column) {
                $value = $values[$position] ?? null;

                // A field with several values comes back as a list. A cell
                // holds one value, so the list is kept as JSON and the
                // column is reported, for the analyst to MV_EXPAND it.
                if (is_array($value)) {
                    $value = (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
                    $multiValued[$column] = true;
                }

                $row[$column] = $value;
            }

            $rows[] = $row;
        }

        return ['rows' => array_slice($rows, 0, $maxRows), 'truncated' => count($rows) > $maxRows, 'multi_valued' => array_keys($multiValued)];
    }

    public function parameters(string $statement): array
    {
        preg_match_all('/\?(from|to)\b/', implode(' | ', $this->guard->commands($statement)), $matches);

        return array_values(array_unique($matches[1]));
    }

    public function hidesResultColumn(Source $source, string $column): bool
    {
        return EsqlGuard::hides($source, $column);
    }

    public function sampleQuery(Source $source, string $table, array $columns, int $limit): string
    {
        return "FROM {$table} | KEEP ".implode(', ', array_map($this->quote(...), $columns)).' | LIMIT '.max(1, $limit);
    }

    public function searches(Source $source): bool
    {
        return true;
    }

    /**
     * Relevance comes from `METADATA _score`: every MATCH adds to it, and a
     * row matching in several fields scores higher.
     */
    public function searchQuery(Source $source, string $table, array $fields, array $columns, string $text, int $limit): string
    {
        $words = '"'.addcslashes(trim((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $text)), '"\\').'"';
        $matches = array_map(fn (string $field): string => 'MATCH('.$this->quote($field).', '.$words.')', $fields);

        return "FROM {$table} METADATA _score | WHERE ".implode(' OR ', $matches)
            .' | SORT _score DESC | KEEP _score, '.implode(', ', array_map($this->quote(...), $columns))
            .' | LIMIT '.max(1, $limit);
    }

    /**
     * True when the last STATS has no BY, every figure it computes is a
     * plain aggregate, and nothing after it could bring a document's value
     * back in.
     */
    public function aggregateOnly(string $statement): bool
    {
        $commands = $this->guard->commands($statement);
        $stats = null;

        foreach ($commands as $position => $command) {
            if (str_starts_with($command, 'stats')) {
                $stats = $position;
            }
        }

        if ($stats === null || preg_match('/\bby\b/', $commands[$stats]) === 1) {
            return false;
        }

        foreach (array_slice($commands, $stats + 1) as $command) {
            if (preg_match('/^(limit|sort|keep|drop|rename|where)\b/', $command) !== 1) {
                return false;
            }
        }

        foreach ($this->items((string) preg_replace('/^stats\s+/', '', $commands[$stats])) as $item) {
            if (preg_match(self::AGGREGATE, trim($item)) !== 1) {
                return false;
            }
        }

        return true;
    }

    private function client(Source $source): SearchClient
    {
        if (! $this->container->bound(SearchClient::class)) {
            throw UnsupportedDriverException::withoutStretch($source->key);
        }

        return $this->container->make(SearchClient::class);
    }

    /**
     * Whether a field is not a column: a metadata field (`_id`, `_index`) or
     * an object that only holds other fields.
     *
     * @param  array<string, array<string, mixed>>  $types
     */
    private function structural(array $types): bool
    {
        foreach ($types as $type => $about) {
            if (in_array($type, ['object', 'nested'], true) || ($about['metadata_field'] ?? false) === true) {
                return true;
            }
        }

        return $types === [];
    }

    /**
     * The nested fields of an index: objects ES|QL cannot read into.
     *
     * @param  array<string, array<string, array<string, mixed>>>  $fields
     * @return list<string>
     */
    private function nested(array $fields): array
    {
        $nested = [];

        foreach ($fields as $field => $types) {
            if (array_key_exists('nested', $types)) {
                $nested[] = (string) $field;
            }
        }

        sort($nested);

        return $nested;
    }

    /**
     * @param  list<string>  $parents
     */
    private function under(string $field, array $parents): bool
    {
        foreach ($parents as $parent) {
            if (str_starts_with($field, $parent.'.')) {
                return true;
            }
        }

        return false;
    }

    private function quote(string $field): string
    {
        return '`'.str_replace('`', '``', $field).'`';
    }

    /**
     * A STATS list split at its top-level commas.
     *
     * @return list<string>
     */
    private function items(string $list): array
    {
        $items = [];
        $depth = 0;
        $current = '';

        foreach (str_split($list) as $char) {
            $depth += match ($char) {
                '(' => 1,
                ')' => -1,
                default => 0,
            };

            if ($char === ',' && $depth === 0) {
                $items[] = $current;
                $current = '';

                continue;
            }

            $current .= $char;
        }

        $items[] = $current;

        return $items;
    }
}
