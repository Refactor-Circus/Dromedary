<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use Laravel\Ai\Responses\Data\ToolCall;
use Laravel\Ai\Tools\Request;
use RefactorCircus\Dromedary\Domains\Analysis\Agents\AnalystAgent;
use RefactorCircus\Dromedary\Domains\Analysis\Support\RunState;
use RefactorCircus\Dromedary\Domains\Analysis\Tools\DescribeTableTool;
use RefactorCircus\Dromedary\Domains\Analysis\Tools\RenderChartTool;
use RefactorCircus\Dromedary\Domains\Analysis\Tools\RunQueryTool;
use RefactorCircus\Dromedary\Domains\Analysis\Tools\SearchTextTool;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\CreateVerifiedQueryAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\CreateVerifiedQueryData;
use RefactorCircus\Dromedary\Domains\Source\Actions\ShowSourceAction;
use RefactorCircus\Dromedary\Domains\Source\Contracts\Engine;
use RefactorCircus\Dromedary\Domains\Source\Contracts\SchemaReader;
use RefactorCircus\Dromedary\Domains\Source\Contracts\SearchClient;
use RefactorCircus\Dromedary\Domains\Source\Engines\DatabaseEngine;
use RefactorCircus\Dromedary\Domains\Source\Engines\ElasticsearchEngine;
use RefactorCircus\Dromedary\Domains\Source\Exceptions\QueryFailedException;
use RefactorCircus\Dromedary\Domains\Source\Exceptions\QueryRejectedException;
use RefactorCircus\Dromedary\Domains\Source\Exceptions\SourceException;
use RefactorCircus\Dromedary\Domains\Source\Exceptions\UnsupportedDriverException;
use RefactorCircus\Dromedary\Domains\Source\Services\Engines;
use RefactorCircus\Dromedary\Domains\Source\Services\QueryRunner;
use RefactorCircus\Dromedary\Domains\Source\Services\SourceRegistry;
use RefactorCircus\Dromedary\Domains\Source\Services\StretchSearchClient;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Dromedary\Facades\Dromedary;
use RefactorCircus\Dromedary\Tests\Fixtures\Catalog\FakeSearchClient;
use RefactorCircus\Stretch\Stretch;

function catalogSource(): Source
{
    return app(SourceRegistry::class)->find('catalog');
}

it('reads a source with the engine its driver names', function (): void {
    FakeSearchClient::install();

    $engines = app(Engines::class);

    expect($engines->for(catalogSource()))->toBeInstanceOf(ElasticsearchEngine::class)
        ->and($engines->for(app(SourceRegistry::class)->find('shop')))->toBeInstanceOf(DatabaseEngine::class)
        ->and(app(SourceRegistry::class)->find('shop')->driver)->toBe('database');
});

it('refuses a driver no engine reads', function (): void {
    config()->set('dromedary.sources.odd', ['driver' => 'mongodb']);

    expect(fn () => app(Engines::class)->for(app(SourceRegistry::class)->find('odd')))
        ->toThrow(UnsupportedDriverException::class, 'has the driver [mongodb], which no engine reads. Known: database, elasticsearch.');
});

it('can be given an engine for another driver', function (): void {
    config()->set('dromedary.sources.odd', ['driver' => 'mongodb']);

    app(Engines::class)->extend('mongodb', ElasticsearchEngine::class);

    expect(app(Engines::class)->for(app(SourceRegistry::class)->find('odd')))->toBeInstanceOf(Engine::class);
});

it('offers each listed index as a table of its visible fields', function (): void {
    $client = FakeSearchClient::install();

    $tables = app(SchemaReader::class)->tables(catalogSource());

    expect(array_keys($tables))->toBe(['products', 'orders-*'])
        ->and($tables['products']->columns)->toBe([
            ['name' => 'name', 'type' => 'text', 'nullable' => true],
            ['name' => 'name.keyword', 'type' => 'keyword', 'nullable' => true],
            ['name' => 'price', 'type' => 'long', 'nullable' => true],
        ])
        ->and($tables['orders-*']->columnNames())->toBe(['customer.id', 'placed_at', 'total'])
        ->and($tables['orders-*']->columns[2]['type'])->toBe('long|double')
        ->and($client->described)->toBe(['readonly:products', 'readonly:orders-*']);
});

it('shows an elasticsearch source with its language', function (): void {
    FakeSearchClient::install();

    $shown = app(ShowSourceAction::class)->execute(catalogSource());

    expect($shown->language)->toBe('ES|QL')->and($shown->tables)->toHaveCount(2);
});

it('needs the indices of an elasticsearch source to be listed', function (): void {
    FakeSearchClient::install();
    config()->set('dromedary.sources.catalog.only', []);

    expect(fn () => app(SchemaReader::class)->tables(catalogSource()))->toThrow(SourceException::class, 'lists no indices');
});

it('names the package an elasticsearch source needs when it is missing', function (): void {
    FakeSearchClient::install();
    app()->offsetUnset(SearchClient::class);

    expect(fn () => app(SchemaReader::class)->tables(catalogSource()))
        ->toThrow(UnsupportedDriverException::class, 'composer require refactor-circus/stretch');
});

it('binds stretch as the search client when stretch is installed', function (): void {
    app()->instance('stretch', Mockery::mock(Stretch::class));

    expect(app(SearchClient::class))->toBeInstanceOf(StretchSearchClient::class);
});

it('runs es|ql capped, under the timeout, on the source\'s connection', function (): void {
    $client = FakeSearchClient::install();
    $client->answer = fn (): array => ['columns' => ['name', 'price'], 'values' => [['Exit device', 30000], ['Mortise lock', 12000], ['Hinge', 900]]];

    config()->set('dromedary.limits.timeout_ms', 7000);

    $result = app(QueryRunner::class)->run(catalogSource(), 'FROM products | KEEP name, price | SORT price DESC', 2);

    expect($client->queries)->toBe([['connection' => 'readonly', 'query' => "FROM products | KEEP name, price | SORT price DESC\n| LIMIT 3", 'timeout' => 7000]])
        ->and($result->columns)->toBe(['name', 'price'])
        ->and($result->rows)->toBe([['name' => 'Exit device', 'price' => 30000], ['name' => 'Mortise lock', 'price' => 12000]])
        ->and($result->rowCount)->toBe(2)
        ->and($result->truncated)->toBeTrue();
});

it('runs the es|ql guard first', function (): void {
    $client = FakeSearchClient::install();

    expect(fn () => app(QueryRunner::class)->run(catalogSource(), 'FROM users'))->toThrow(QueryRejectedException::class)
        ->and($client->queries)->toBe([]);
});

it('drops a hidden field from a result, whatever the query asked for', function (): void {
    $client = FakeSearchClient::install();
    $client->answer = fn (): array => [
        'columns' => ['customer.id', 'customer.email', 'customer.email.keyword', 'tags'],
        'values' => [['c1', 'a@b.c', 'a@b.c', ['new', 'vip']]],
    ];

    expect(app(QueryRunner::class)->run(catalogSource(), 'FROM orders-* | KEEP customer.*, tags')->rows)
        ->toBe([['customer.id' => 'c1', 'tags' => '["new","vip"]']]);
});

it('reports an elasticsearch failure as a failed query', function (): void {
    $client = FakeSearchClient::install();
    $client->answer = fn () => throw new RuntimeException('Unknown column [nope]');

    expect(fn () => app(QueryRunner::class)->run(catalogSource(), 'FROM products | KEEP nope'))
        ->toThrow(QueryFailedException::class, 'Query on [catalog] failed: Unknown column [nope]');
});

it('samples a table with the visible fields only', function (): void {
    $client = FakeSearchClient::install();

    app(QueryRunner::class)->sample(catalogSource(), 'orders-*', ['customer.id', 'total']);

    expect($client->queries[0]['query'])->toBe("FROM orders-* | KEEP `customer.id`, `total` | LIMIT 3\n| LIMIT 4");
});

it('knows an es|ql query that returns only aggregates', function (string $query, bool $aggregate): void {
    expect(app(ElasticsearchEngine::class)->aggregateOnly($query))->toBe($aggregate);
})->with([
    ['FROM products | STATS n = COUNT(*)', true],
    ['FROM products | WHERE price > 1 | STATS n = COUNT(*), top = MAX(price), AVG(price) | LIMIT 1', true],
    ['FROM products | STATS COUNT_DISTINCT(name.keyword)', true],
    ['FROM products | STATS n = COUNT(*) BY name.keyword', false],
    ['FROM products | STATS v = VALUES(name.keyword)', false],
    ['FROM products | STATS n = COUNT(*) | EVAL x = "a"', false],
    ['FROM products | STATS n = COUNT(*) BY name | STATS m = MAX(n)', true],
    ['FROM products | LIMIT 5', false],
    ['FROM products | WHERE name == "| STATS n = COUNT(*)"', false],
]);

it('keeps the rows of an elasticsearch source from the model when it does not share them', function (): void {
    $client = FakeSearchClient::install();
    config()->set('dromedary.sources.catalog.share_rows', false);
    $client->answer = fn (string $query): array => str_contains($query, 'STATS') ? ['columns' => ['n'], 'values' => [[3]]] : ['columns' => ['name'], 'values' => [['Mortise lock']]];

    Dromedary::fake();

    $run = new RunState(catalogSource(), Dromedary::ask('catalog', 'x', admin()), 15, CarbonImmutable::now()->addMinute());
    $tool = app()->make(RunQueryTool::class, ['run' => $run]);

    expect($tool->handle(new Request(['query' => 'FROM products | KEEP name'])))->not->toContain('Mortise lock')
        ->and(json_decode((string) $tool->handle(new Request(['query' => 'FROM products | STATS n = COUNT(*)'])), true)['rows'])->toBe([['n' => 3]])
        ->and((string) app()->make(DescribeTableTool::class, ['run' => $run])->handle(new Request(['table' => 'products'])))->toContain('"name":"price"')->not->toContain('internal');
});

it('answers a question about an elasticsearch source with es|ql', function (): void {
    $client = FakeSearchClient::install();

    AnalystAgent::fake([new ToolCall('c1', 'run-query', ['query' => 'FROM products | STATS n = COUNT(*)']), 'There are 3 products.']);

    $answer = Dromedary::ask('catalog', 'How many products?', admin())->refresh()->load('steps');

    expect($answer->content)->toBe('There are 3 products.')
        ->and($answer->steps[0]->input)->toBe('FROM products | STATS n = COUNT(*)')
        ->and($client->queries[0]['query'])->toStartWith('FROM products | STATS n = COUNT(*)');

    AnalystAgent::assertPrompted(function ($prompt): bool {
        $instructions = (string) $prompt->agent->instructions();

        return str_contains($instructions, 'Write ES|QL for Elasticsearch, not SQL.')
            && str_contains($instructions, 'Prices are in cents.')
            && ! str_contains($instructions, 'Write SQL for');
    });
});

it('checks saved knowledge with the guard of its source', function (): void {
    FakeSearchClient::install();

    $source = catalogSource();

    $saved = app(CreateVerifiedQueryAction::class)->execute($source, new CreateVerifiedQueryData('How many products?', 'FROM products | STATS n = COUNT(*)'));

    expect($saved->query)->toBe('FROM products | STATS n = COUNT(*)');

    expect(fn () => app(CreateVerifiedQueryAction::class)->execute($source, new CreateVerifiedQueryData('How many?', 'SELECT COUNT(*) FROM products')))
        ->toThrow(ValidationException::class, 'must start with FROM');
});

it('reaches elasticsearch through stretch, on the named connection, for two reads only', function (): void {
    $stretch = Mockery::mock(Stretch::class);
    $stretch->shouldReceive('connection')->with('readonly')->twice()->andReturnSelf();
    $stretch->shouldReceive('fieldCaps')->with('products', ['*'])->once()->andReturn(['indices' => ['products'], 'fields' => ['price' => ['long' => ['type' => 'long']]]]);
    $stretch->shouldReceive('esql')->with('FROM products | LIMIT 1', [], 5000)->once()->andReturn([
        'took' => 3,
        'columns' => [['name' => 'price', 'type' => 'long'], ['name' => 'name', 'type' => 'keyword']],
        'values' => [[900, 'Hinge']],
    ]);

    $client = new StretchSearchClient($stretch);

    expect($client->fields('readonly', 'products'))->toBe(['price' => ['long' => ['type' => 'long']]])
        ->and($client->esql('readonly', 'FROM products | LIMIT 1', 5000))->toBe(['columns' => ['price', 'name'], 'values' => [[900, 'Hinge']]]);
});

it('reads an empty field list and an empty result as empty', function (): void {
    $stretch = Mockery::mock(Stretch::class);
    $stretch->shouldReceive('connection')->andReturnSelf();
    $stretch->shouldReceive('fieldCaps')->andReturn([]);
    $stretch->shouldReceive('esql')->andReturn([]);

    $client = new StretchSearchClient($stretch);

    expect($client->fields('readonly', 'nothing-*'))->toBe([])
        ->and($client->esql('readonly', 'FROM products', 1))->toBe(['columns' => [], 'values' => []]);
});

it('leaves nested fields out of a table and says they cannot be queried', function (): void {
    FakeSearchClient::install();

    $products = app(SchemaReader::class)->describe(catalogSource(), 'products');

    expect($products->columnNames())->toBe(['name', 'name.keyword', 'price'])
        ->and($products->unqueryable)->toBe(['variants'])
        ->and($products->toArray()['unqueryable'])->toBe(['variants'])
        ->and(app(SchemaReader::class)->describe(catalogSource(), 'orders-*')->unqueryable)->toBe([]);
});

it('does not name a hidden nested field', function (): void {
    FakeSearchClient::install();
    config()->set('dromedary.sources.catalog.hidden_columns', ['variants']);

    expect(app(SchemaReader::class)->describe(catalogSource(), 'products')->unqueryable)->toBe([]);
});

it('reports the columns whose cells hold several values', function (): void {
    $client = FakeSearchClient::install();
    $client->answer = fn (): array => ['columns' => ['name', 'tags'], 'values' => [['Hinge', 'steel'], ['Lock', ['brass', 'steel']]]];

    $result = app(QueryRunner::class)->run(catalogSource(), 'FROM products | KEEP name, tags');

    expect($result->multiValued)->toBe(['tags'])
        ->and($result->rows[1]['tags'])->toBe('["brass","steel"]')
        ->and(app(QueryRunner::class)->run(app(SourceRegistry::class)->find('shop'), 'SELECT name FROM products')->multiValued)->toBe([]);
});

it('tells the analyst how to expand a multi-valued column, and refuses to chart one', function (): void {
    $client = FakeSearchClient::install();
    $client->answer = fn (): array => ['columns' => ['name', 'tags'], 'values' => [['Lock', ['brass', 'steel']]]];

    Dromedary::fake();

    $run = new RunState(catalogSource(), Dromedary::ask('catalog', 'x', admin()), 15, CarbonImmutable::now()->addMinute());

    $shown = json_decode((string) app()->make(RunQueryTool::class, ['run' => $run])->handle(new Request(['query' => 'FROM products | KEEP name, tags'])), true);

    expect($shown['multi_valued_columns'])->toBe(['tags'])->and($shown['note'])->toContain('MV_EXPAND');

    $chart = app()->make(RenderChartTool::class, ['run' => $run])->handle(new Request([
        'title' => 'Tags',
        'query' => 'FROM products | KEEP name, tags',
        'spec' => json_encode(['mark' => 'bar', 'encoding' => ['x' => ['field' => 'tags'], 'y' => ['field' => 'name']]]),
    ]));

    expect($chart)->toContain('these columns hold several: tags')->toContain('MV_EXPAND')
        ->and($run->answer->charts()->count())->toBe(0);
});

it('gives the analyst a ranked text search on a source that can rank', function (): void {
    FakeSearchClient::install();

    Dromedary::fake();

    $admin = admin();

    $names = fn (Source $source): array => array_map(
        fn ($tool) => $tool->name(),
        [...(new AnalystAgent(new RunState($source, Dromedary::ask($source->key, 'x', $admin), 15, CarbonImmutable::now()->addMinute())))->tools()],
    );

    expect($names(catalogSource()))->toBe(['list-tables', 'describe-table', 'run-query', 'render-chart', 'search-text'])
        ->and($names(app(SourceRegistry::class)->find('shop')))->toBe(['list-tables', 'describe-table', 'run-query', 'render-chart']);
});

it('searches a table by relevance through the runner', function (): void {
    $client = FakeSearchClient::install();
    $client->answer = fn (): array => ['columns' => ['_score', 'name', 'name.keyword', 'price'], 'values' => [[4.2, 'Mortise lock', 'Mortise lock', 12000]]];

    AnalystAgent::fake([new ToolCall('c1', 'search-text', ['table' => 'products', 'text' => 'mortise "lock" \\ 5']), 'Found it.']);

    $answer = Dromedary::ask('catalog', 'Do we sell a mortise lock?', admin())->refresh()->load('steps');

    expect($client->queries[0]['query'])->toBe('FROM products METADATA _score | WHERE MATCH(`name`, "mortise \\"lock\\" \\\\ 5") | SORT _score DESC | KEEP _score, `name`, `name.keyword`, `price` | LIMIT 10'."\n| LIMIT 11")
        ->and($answer->steps[0]->tool)->toBe('search-text')
        ->and($answer->steps[0]->input)->toBe('products: mortise "lock" \\ 5')
        ->and($answer->steps[0]->row_count)->toBe(1)
        ->and($answer->steps[0]->error)->toBeNull();
});

it('searches the fields it is given, and only ones the table offers', function (): void {
    $client = FakeSearchClient::install();

    Dromedary::fake();

    $run = new RunState(catalogSource(), Dromedary::ask('catalog', 'x', admin()), 15, CarbonImmutable::now()->addMinute());
    $tool = app()->make(SearchTextTool::class, ['run' => $run]);

    $tool->handle(new Request(['table' => 'products', 'text' => 'lock', 'fields' => ['name', 'name.keyword'], 'limit' => 500]));

    expect($client->queries[0]['query'])->toContain('WHERE MATCH(`name`, "lock") OR MATCH(`name.keyword`, "lock")')->toContain('| LIMIT 50')
        ->and($tool->handle(new Request(['table' => 'products', 'text' => 'lock', 'fields' => ['internal.cost']])))->toContain('has no column [internal.cost]')
        ->and($tool->handle(new Request(['table' => 'products', 'text' => ' '])))->toContain('Give the words')
        ->and($tool->handle(new Request(['table' => 'orders-*', 'text' => 'lock'])))->toContain('has no text column')
        ->and($tool->handle(new Request(['table' => 'users', 'text' => 'lock'])))->toContain('has no table [users]')
        ->and($client->queries)->toHaveCount(1);
});

it('keeps searched rows from the model on a source that does not share them', function (): void {
    $client = FakeSearchClient::install();
    config()->set('dromedary.sources.catalog.share_rows', false);
    $client->answer = fn (): array => ['columns' => ['_score', 'name'], 'values' => [[4.2, 'Mortise lock']]];

    Dromedary::fake();

    $run = new RunState(catalogSource(), Dromedary::ask('catalog', 'x', admin()), 15, CarbonImmutable::now()->addMinute());

    expect((string) app()->make(SearchTextTool::class, ['run' => $run])->handle(new Request(['table' => 'products', 'text' => 'lock'])))
        ->not->toContain('Mortise lock')->toContain('"row_count":1');
});

it('has no ranked search on a database', function (): void {
    $shop = app(SourceRegistry::class)->find('shop');

    expect(app(QueryRunner::class)->searches($shop))->toBeFalse();
    expect(fn () => app(QueryRunner::class)->search($shop, 'products', ['name'], ['name'], 'lock', 5))->toThrow(QueryRejectedException::class, 'no ranked text search');
});
