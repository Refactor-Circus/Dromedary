<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Tests\Fixtures\Catalog;

use Closure;
use RefactorCircus\Dromedary\Domains\Source\Contracts\SearchClient;

/**
 * Elasticsearch as a source sees it, held in memory: the fields of two
 * indices, and whatever a test says an ES|QL query returns.
 */
final class FakeSearchClient implements SearchClient
{
    /** @var list<array{connection: string, query: string, timeout: int, params?: array<string, string>}> */
    public array $queries = [];

    /** @var list<string> */
    public array $described = [];

    /** @var Closure(string): array{columns: list<string>, values: list<list<mixed>>} */
    public Closure $answer;

    public function __construct()
    {
        $this->answer = fn (string $query): array => ['columns' => ['n'], 'values' => [[3]]];
    }

    /**
     * The `catalog` source: two offered tables, a hidden field with a
     * sub-field, and a hidden pattern.
     *
     * @return array<string, mixed>
     */
    public static function source(): array
    {
        return [
            'driver' => 'elasticsearch',
            'connection' => 'readonly',
            'label' => 'Catalog',
            'only' => ['products', 'orders-*'],
            'hidden_columns' => ['customer.email', 'internal.*'],
            'notes' => 'Prices are in cents.',
        ];
    }

    public static function install(): self
    {
        config()->set('dromedary.sources.catalog', self::source());

        $client = new self;

        app()->instance(SearchClient::class, $client);

        return $client;
    }

    public function fields(string $connection, string $index): array
    {
        $this->described[] = $connection.':'.$index;

        $keyword = ['keyword' => ['type' => 'keyword', 'metadata_field' => false, 'searchable' => true, 'aggregatable' => true]];

        return match ($index) {
            'products' => [
                '_id' => ['_id' => ['type' => '_id', 'metadata_field' => true]],
                '_index' => ['_index' => ['type' => '_index', 'metadata_field' => true]],
                'name' => ['text' => ['type' => 'text', 'metadata_field' => false]],
                'name.keyword' => $keyword,
                'price' => ['long' => ['type' => 'long', 'metadata_field' => false]],
                'internal' => ['object' => ['type' => 'object', 'metadata_field' => false]],
                'internal.cost' => ['long' => ['type' => 'long', 'metadata_field' => false]],
                'variants' => ['nested' => ['type' => 'nested', 'metadata_field' => false]],
                'variants.sku' => $keyword,
                'variants.stock' => ['long' => ['type' => 'long', 'metadata_field' => false]],
            ],
            'orders-*' => [
                'total' => ['long' => ['type' => 'long'], 'double' => ['type' => 'double']],
                'customer' => ['object' => ['type' => 'object']],
                'customer.id' => $keyword,
                'customer.email' => ['text' => ['type' => 'text']],
                'customer.email.keyword' => $keyword,
                'placed_at' => ['date' => ['type' => 'date']],
            ],
            default => [],
        };
    }

    public function esql(string $connection, string $query, int $timeoutMs, array $params = []): array
    {
        $this->queries[] = ['connection' => $connection, 'query' => $query, 'timeout' => $timeoutMs] + ($params === [] ? [] : ['params' => $params]);

        return ($this->answer)($query);
    }
}
