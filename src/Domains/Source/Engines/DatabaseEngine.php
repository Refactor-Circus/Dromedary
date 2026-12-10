<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Engines;

use Carbon\CarbonImmutable;
use RefactorCircus\Dromedary\Domains\Source\Contracts\Engine;
use RefactorCircus\Dromedary\Domains\Source\Contracts\StatementGuard;
use RefactorCircus\Dromedary\Domains\Source\Exceptions\QueryRejectedException;
use RefactorCircus\Dromedary\Domains\Source\Services\SourceRegistry;
use RefactorCircus\Dromedary\Domains\Source\Support\AggregateOnly;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Dromedary\Domains\Source\Support\TableSchema;

/**
 * Reads a Laravel database connection with SQL: the statement guard, then a
 * read-only transaction with a statement timeout that is always rolled back.
 */
final class DatabaseEngine implements Engine
{
    public function __construct(
        private readonly SourceRegistry $sources,
        private readonly StatementGuard $guard,
    ) {}

    public function language(Source $source): string
    {
        return $this->sources->dialect($source)->name();
    }

    public function guidance(Source $source): string
    {
        $version = trim($this->sources->dialect($source)->name().' '.$this->sources->connection($source)->getServerVersion());

        return "Write SQL for {$version}. Every query is a single read-only SELECT (or WITH ... SELECT).\n"
            .'- When a question is about a period (last month, this year, recently), do not write the dates into the query. Compare the date column to the parameters :from and :to (`ordered_on >= :from AND ordered_on < :to`; :to is exclusive) and pass `range` with the period. The person can then look at the same chart for another period.';
    }

    public function introspect(Source $source): array
    {
        // The dialect is resolved first, so an unsupported driver is refused
        // before anything is read from it.
        $this->sources->dialect($source);

        $builder = $this->sources->connection($source)->getSchemaBuilder();
        $all = [];
        $tables = [];

        foreach ($builder->getTables() as $table) {
            $name = $table['name'];
            $all[] = strtolower($name);

            if (! $source->exposes($name)) {
                continue;
            }

            $columns = [];

            foreach ($builder->getColumns($name) as $column) {
                if (! $source->hides($name, $column['name'])) {
                    $columns[] = ['name' => $column['name'], 'type' => $column['type_name'], 'nullable' => $column['nullable']];
                }
            }

            $primary = [];

            foreach ($builder->getIndexes($name) as $index) {
                if ($index['primary']) {
                    $primary = $index['columns'];
                }
            }

            $foreign = [];

            foreach ($builder->getForeignKeys($name) as $key) {
                if ($source->exposes($key['foreign_table'])) {
                    $foreign[] = ['columns' => $key['columns'], 'references' => $key['foreign_table'], 'on' => $key['foreign_columns']];
                }
            }

            $tables[] = new TableSchema($name, $columns, $primary, $foreign);
        }

        return ['all' => $all, 'tables' => $tables];
    }

    public function check(Source $source, string $query): string
    {
        return $this->guard->check($source, $query);
    }

    public function execute(Source $source, string $statement, int $maxRows, int $timeoutMs, array $parameters = []): array
    {
        $bindings = [];

        foreach ($parameters as $name => $value) {
            // A bound on a day is sent as the day alone, which compares the
            // same against a date and a timestamp column on every database.
            $moment = CarbonImmutable::instance($value);
            $bindings[$name] = $moment->format($moment->format('H:i:s') === '00:00:00' ? 'Y-m-d' : 'Y-m-d H:i:s');
        }

        $dialect = $this->sources->dialect($source);
        $connection = $this->sources->connection($source);
        $rows = [];
        $truncated = false;

        $dialect->open($connection, $timeoutMs);

        try {
            // The write PDO, which holds the read-only transaction: a
            // connection with read replicas would otherwise read outside it.
            $cursor = $connection->cursor($statement, $bindings, false);

            foreach ($cursor as $row) {
                if (count($rows) >= $maxRows) {
                    $truncated = true;

                    break;
                }

                $read = [];

                foreach ((array) $row as $column => $value) {
                    $read[(string) $column] = $value;
                }

                $rows[] = $read;
            }

            unset($cursor);
        } finally {
            $dialect->close($connection);
        }

        return ['rows' => $rows, 'truncated' => $truncated];
    }

    public function parameters(string $statement): array
    {
        // Outside strings and quoted names only: `'12:from'` is no parameter.
        $bare = (string) preg_replace('/\'(?:[^\']|\'\')*\'|"(?:[^"]|"")*"|`[^`]*`/', "''", $statement);

        preg_match_all('/(?<![:\w]):(from|to)\b/i', $bare, $matches);

        return array_values(array_unique(array_map(strtolower(...), $matches[1])));
    }

    /**
     * Any hidden column's bare name: a result column of that name is dropped
     * whichever table it came from.
     */
    public function hidesResultColumn(Source $source, string $column): bool
    {
        $column = strtolower($column);

        foreach ($source->hiddenColumns as $hidden) {
            if (substr((string) strrchr($hidden, '.'), 1) === $column) {
                return true;
            }
        }

        return false;
    }

    public function sampleQuery(Source $source, string $table, array $columns, int $limit): string
    {
        $dialect = $this->sources->dialect($source);

        return 'select '.implode(', ', array_map($dialect->quote(...), $columns)).' from '.$dialect->quote($table);
    }

    public function searches(Source $source): bool
    {
        return false;
    }

    public function searchQuery(Source $source, string $table, array $fields, array $columns, string $text, int $limit): string
    {
        throw QueryRejectedException::because('this source has no ranked text search. Filter with LIKE in run-query.');
    }

    public function aggregateOnly(string $statement): bool
    {
        return AggregateOnly::matches($statement);
    }
}
