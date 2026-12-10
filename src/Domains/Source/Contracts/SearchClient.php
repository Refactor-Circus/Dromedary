<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Contracts;

/**
 * All of Elasticsearch an Elasticsearch source can reach: the fields of an
 * index and an ES|QL query. Nothing here writes, and the engine is never
 * handed a wider client.
 */
interface SearchClient
{
    /**
     * The `fields` of a `_field_caps` response for every field of the index,
     * alias or pattern: field name, then type, then what is known of it.
     *
     * @return array<string, array<string, array<string, mixed>>>
     */
    public function fields(string $connection, string $index): array;

    /**
     * Run an ES|QL query, cancelled on the cluster at the timeout. `$params`
     * are its named parameters (`?from`), sent beside the query, never in it.
     *
     * @param  array<string, string>  $params
     * @return array{columns: list<string>, values: list<list<mixed>>}
     */
    public function esql(string $connection, string $query, int $timeoutMs, array $params = []): array;
}
