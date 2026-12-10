<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Services;

use RefactorCircus\Dromedary\Domains\Source\Contracts\SearchClient;
use RefactorCircus\Stretch\Stretch;

/**
 * Elasticsearch through Stretch, narrowed to the two reads a source needs.
 * Stretch's own client can write; nothing outside this class holds it.
 */
final class StretchSearchClient implements SearchClient
{
    public function __construct(private readonly Stretch $stretch) {}

    public function fields(string $connection, string $index): array
    {
        /** @var array<string, array<string, array<string, mixed>>> $fields */
        $fields = (array) ($this->stretch->connection($connection)->fieldCaps($index, ['*'])['fields'] ?? []);

        return $fields;
    }

    public function esql(string $connection, string $query, int $timeoutMs, array $params = []): array
    {
        $options = [];

        foreach ($params as $name => $value) {
            $options['params'][] = [$name => $value];
        }

        $response = $this->stretch->connection($connection)->esql($query, $options, $timeoutMs);

        $columns = [];

        foreach ((array) ($response['columns'] ?? []) as $column) {
            $columns[] = is_array($column) && is_scalar($column['name'] ?? null) ? (string) $column['name'] : '';
        }

        $values = [];

        foreach ((array) ($response['values'] ?? []) as $row) {
            $values[] = array_values((array) $row);
        }

        return ['columns' => $columns, 'values' => $values];
    }
}
