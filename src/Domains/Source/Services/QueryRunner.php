<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Services;

use Illuminate\Contracts\Config\Repository;
use RefactorCircus\Dromedary\Domains\Source\Contracts\Engine;
use RefactorCircus\Dromedary\Domains\Source\Exceptions\QueryFailedException;
use RefactorCircus\Dromedary\Domains\Source\Exceptions\QueryRejectedException;
use RefactorCircus\Dromedary\Domains\Source\Support\QueryResult;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Dromedary\Domains\Source\Support\TimeRange;
use RefactorCircus\Dromedary\Exceptions\DromedaryException;
use Throwable;

/**
 * The only path a query takes to a source, whatever its engine. Every query
 * passes the engine's guard, runs read-only under the statement timeout,
 * yields at most `limits.max_rows` rows, and loses any column that carries a
 * hidden column's name.
 */
final class QueryRunner
{
    public function __construct(
        private readonly Engines $engines,
        private readonly Repository $config,
    ) {}

    /**
     * @param  TimeRange|null  $range  The period for a query that uses the `from` and `to` parameters; such a query is refused without one.
     */
    public function run(Source $source, string $query, ?int $maxRows = null, ?TimeRange $range = null): QueryResult
    {
        $engine = $this->engines->for($source);
        $statement = $engine->check($source, $query);
        $max = max(1, $maxRows ?? $this->limit('max_rows', 5000));
        $parameters = [];

        foreach ($engine->parameters($statement) as $name) {
            if ($range === null) {
                throw QueryRejectedException::because('the query uses the time-range parameters from and to, and no range was given. Pass `range`, such as last_30_days.');
            }

            $parameters[$name] = $name === 'from' ? $range->from : $range->to;
        }

        $started = hrtime(true);

        try {
            $read = $engine->execute($source, $statement, $max, $this->limit('timeout_ms', 15000), $parameters);
        } catch (DromedaryException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw QueryFailedException::forSource($source->key, $exception);
        }

        $rows = array_map(
            fn (array $row): array => $this->visible($engine, $source, $row),
            array_slice($read['rows'], 0, $max),
        );

        return new QueryResult(
            columns: $rows === [] ? [] : array_keys($rows[0]),
            rows: $rows,
            rowCount: count($rows),
            truncated: $read['truncated'] || count($read['rows']) > $max,
            durationMs: (int) ((hrtime(true) - $started) / 1_000_000),
            multiValued: $rows === [] ? [] : array_values(array_intersect($read['multi_valued'] ?? [], array_keys($rows[0]))),
        );
    }

    /**
     * A few rows of one offered table, visible columns only.
     *
     * @param  list<string>  $columns
     */
    public function sample(Source $source, string $table, array $columns, int $limit = 3): QueryResult
    {
        if ($columns === []) {
            return new QueryResult([], [], 0, false, 0);
        }

        return $this->run($source, $this->engines->for($source)->sampleQuery($source, $table, $columns, $limit), $limit);
    }

    /**
     * Whether the source can rank rows by how well they match some words.
     */
    public function searches(Source $source): bool
    {
        return $this->engines->for($source)->searches($source);
    }

    /**
     * The rows of one offered table that best match the words, best first.
     *
     * @param  list<string>  $fields
     * @param  list<string>  $columns
     */
    public function search(Source $source, string $table, array $fields, array $columns, string $text, int $limit): QueryResult
    {
        return $this->run($source, $this->engines->for($source)->searchQuery($source, $table, $fields, $columns, $text, $limit), $limit);
    }

    /**
     * Whether a query uses the time-range parameters, so it can be run for
     * another period.
     */
    public function ranged(Source $source, string $query): bool
    {
        $engine = $this->engines->for($source);

        return $engine->parameters($engine->check($source, $query)) !== [];
    }

    /**
     * Whether a query returns nothing but aggregates.
     */
    public function aggregateOnly(Source $source, string $query): bool
    {
        return $this->engines->for($source)->aggregateOnly($query);
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function visible(Engine $engine, Source $source, array $row): array
    {
        $visible = [];

        foreach ($row as $column => $value) {
            if ($engine->hidesResultColumn($source, $column)) {
                continue;
            }

            $visible[$column] = match (true) {
                $value === null, is_int($value), is_float($value), is_bool($value) => $value,
                is_string($value) => mb_check_encoding($value, 'UTF-8') ? $value : '[binary]',
                default => '[unreadable]',
            };
        }

        return $visible;
    }

    private function limit(string $key, int $default): int
    {
        $value = $this->config->get('dromedary.limits.'.$key);

        return is_numeric($value) && (int) $value > 0 ? (int) $value : $default;
    }
}
