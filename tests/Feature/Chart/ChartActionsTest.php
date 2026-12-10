<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Dromedary\Domains\Chart\Actions\ListChartsAction;
use RefactorCircus\Dromedary\Domains\Chart\Actions\SaveChartAction;
use RefactorCircus\Dromedary\Domains\Chart\Actions\ShowChartAction;
use RefactorCircus\Dromedary\Domains\Chart\Actions\StoreChartAction;
use RefactorCircus\Dromedary\Domains\Chart\Actions\UnsaveChartAction;
use RefactorCircus\Dromedary\Domains\Chart\Actions\UpdateChartAction;
use RefactorCircus\Dromedary\Domains\Chart\Data\ListChartsData;
use RefactorCircus\Dromedary\Domains\Chart\Data\ShowChartData;
use RefactorCircus\Dromedary\Domains\Chart\Data\StoreChartData;
use RefactorCircus\Dromedary\Domains\Chart\Data\UpdateChartData;
use RefactorCircus\Dromedary\Domains\Chart\Models\ChartModel;
use RefactorCircus\Dromedary\Domains\Source\Exceptions\QueryRejectedException;
use RefactorCircus\Dromedary\Domains\Source\Services\QueryRunner;
use RefactorCircus\Dromedary\Domains\Source\Services\SourceRegistry;
use RefactorCircus\Dromedary\Domains\Source\Support\TimeRange;
use RefactorCircus\Dromedary\Tests\Fixtures\Catalog\FakeSearchClient;

const REVENUE = 'SELECT SUM(total) AS revenue FROM orders WHERE ordered_on >= :from AND ordered_on < :to';

function chart(string $title = 'Prices', string $query = 'SELECT name, price FROM products ORDER BY id', ?string $range = null, string $source = 'shop'): ChartModel
{
    return app(StoreChartAction::class)->execute(new StoreChartData(
        $source,
        $title,
        ['mark' => 'bar', 'encoding' => ['x' => ['field' => 'name'], 'y' => ['field' => 'price']]],
        $query,
        $range,
    ));
}

it('shows a chart with the rows its query returns now', function (): void {
    $rendered = app(ShowChartAction::class)->execute(chart());

    expect($rendered->error)->toBeNull()
        ->and($rendered->columns)->toBe(['name', 'price'])
        ->and($rendered->rows)->toHaveCount(3)
        ->and($rendered->rows[0])->toBe(['name' => 'Mortise lock', 'price' => 12000])
        ->and($rendered->truncated)->toBeFalse()
        ->and($rendered->window)->toBeNull();
});

it('caches a chart\'s rows for the chart ttl, unless fresh rows are asked for', function (): void {
    config()->set('dromedary.charts.ttl', 300);
    $chart = chart();

    app(ShowChartAction::class)->execute($chart);
    DB::connection('shop')->table('products')->insert(['name' => 'Hinge', 'line' => 'hinges', 'price' => 500]);

    expect(app(ShowChartAction::class)->execute($chart)->rows)->toHaveCount(3)
        ->and(app(ShowChartAction::class)->execute($chart, new ShowChartData(fresh: true))->rows)->toHaveCount(4);

    DB::connection('shop')->table('products')->insert(['name' => 'Closer', 'line' => 'closers', 'price' => 900]);

    expect(app(ShowChartAction::class)->execute($chart)->rows)->toHaveCount(4);

    $this->travel(301)->seconds();

    expect(app(ShowChartAction::class)->execute($chart)->rows)->toHaveCount(5);
});

it('answers a chart whose query no longer runs with its spec and the reason', function (string $statement, string $reason): void {
    $chart = chart(query: 'SELECT name FROM products');

    ChartModel::query()->whereKey($chart->id)->update(['query' => $statement]);

    $rendered = app(ShowChartAction::class)->execute($chart->refresh());

    expect($rendered->rows)->toBe([])
        ->and($rendered->error)->toContain($reason)
        ->and($rendered->chart->spec['mark'])->toBe('bar');
})->with([
    'refused by the guard' => ['SELECT value FROM secrets', 'table [secrets] is not available'],
    'failing in the database' => ['SELECT gone FROM products', 'Query on [shop] failed'],
]);

it('shows a ranged chart for its own period, a named one, or two dates', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-02-10 09:00:00'));

    $chart = chart('Revenue', REVENUE, 'this_month');

    $own = app(ShowChartAction::class)->execute($chart);
    $january = app(ShowChartAction::class)->execute($chart, new ShowChartData(range: 'last_month'));
    $picked = app(ShowChartAction::class)->execute($chart, new ShowChartData(from: '2026-01-11', to: '2026-02-01'));

    expect($own->rows)->toBe([['revenue' => 90000]])
        ->and($own->window?->toArray())->toMatchArray(['range' => 'this_month'])
        ->and($own->window?->from->toDateString())->toBe('2026-02-01')
        ->and($january->rows)->toBe([['revenue' => 32000]])
        ->and($picked->rows)->toBe([['revenue' => 38000]])
        ->and($picked->window?->preset)->toBeNull()
        ->and($picked->window?->to->toDateString())->toBe('2026-02-02');
});

it('caches each period of a chart apart', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-02-10 09:00:00'));

    $chart = chart('Revenue', REVENUE, 'this_month');

    app(ShowChartAction::class)->execute($chart);
    DB::connection('shop')->table('orders')->insert(['customer_id' => 1, 'product_id' => 1, 'quantity' => 1, 'total' => 1000, 'ordered_on' => '2026-01-20']);

    expect(app(ShowChartAction::class)->execute($chart)->rows)->toBe([['revenue' => 90000]])
        ->and(app(ShowChartAction::class)->execute($chart, new ShowChartData(range: 'last_month'))->rows)->toBe([['revenue' => 33000]]);
});

it('ignores a period asked of a chart that takes none', function (): void {
    $rendered = app(ShowChartAction::class)->execute(chart(), new ShowChartData(range: 'today'));

    expect($rendered->rows)->toHaveCount(3)->and($rendered->window)->toBeNull();
});

it('binds the period, and never writes it into the query', function (): void {
    $source = app(SourceRegistry::class)->find('shop');
    $runner = app(QueryRunner::class);

    DB::connection('shop')->enableQueryLog();
    $runner->run($source, REVENUE, range: TimeRange::between('2026-01-11', '2026-02-01'));

    $logged = collect(DB::connection('shop')->getQueryLog())->firstWhere('query', REVENUE);

    expect($logged['bindings'] ?? null)->toBe(['from' => '2026-01-11', 'to' => '2026-02-02'])
        ->and($runner->ranged($source, REVENUE))->toBeTrue()
        ->and($runner->ranged($source, "SELECT ':from' AS label, name FROM products"))->toBeFalse()
        ->and($runner->run($source, "SELECT ':from' AS label FROM products", 1)->rows)->toBe([['label' => ':from']]);

    expect(fn () => $runner->run($source, REVENUE))->toThrow(QueryRejectedException::class, 'no range was given');
});

it('binds only the parameter a query uses', function (): void {
    $result = app(QueryRunner::class)->run(
        app(SourceRegistry::class)->find('shop'),
        'SELECT COUNT(*) AS n FROM orders WHERE ordered_on >= :from',
        range: TimeRange::between('2026-01-31', '2026-02-05'),
    );

    expect($result->rows)->toBe([['n' => 2]]);
});

it('sends an es|ql period as named parameters beside the query', function (): void {
    $client = FakeSearchClient::install();
    $source = app(SourceRegistry::class)->find('catalog');
    $query = 'FROM orders-* | WHERE placed_at >= TO_DATETIME(?from) AND placed_at < TO_DATETIME(?to) | STATS total = SUM(total)';

    app(QueryRunner::class)->run($source, $query, range: TimeRange::between('2026-01-11', '2026-02-01'));

    expect($client->queries[0]['query'])->toStartWith($query)
        ->and($client->queries[0]['params'])->toBe(['from' => '2026-01-11T00:00:00Z', 'to' => '2026-02-02T00:00:00Z'])
        ->and(app(QueryRunner::class)->ranged($source, $query))->toBeTrue()
        ->and(app(QueryRunner::class)->ranged($source, 'FROM products | WHERE name == "?from"'))->toBeFalse();
});

it('knows its named ranges', function (string $preset, string $from, string $to): void {
    $range = TimeRange::preset($preset, CarbonImmutable::parse('2026-03-15 14:30:00'));

    expect($range->from->toDateTimeString())->toBe($from)
        ->and($range->to->toDateTimeString())->toBe($to)
        ->and($range->key())->toBe($preset);
})->with([
    ['today', '2026-03-15 00:00:00', '2026-03-16 00:00:00'],
    ['yesterday', '2026-03-14 00:00:00', '2026-03-15 00:00:00'],
    ['last_7_days', '2026-03-09 00:00:00', '2026-03-16 00:00:00'],
    ['last_30_days', '2026-02-14 00:00:00', '2026-03-16 00:00:00'],
    ['last_90_days', '2025-12-16 00:00:00', '2026-03-16 00:00:00'],
    ['last_12_months', '2025-03-16 00:00:00', '2026-03-16 00:00:00'],
    ['this_month', '2026-03-01 00:00:00', '2026-03-16 00:00:00'],
    ['last_month', '2026-02-01 00:00:00', '2026-03-01 00:00:00'],
    ['this_year', '2026-01-01 00:00:00', '2026-03-16 00:00:00'],
    ['all_time', '1970-01-01 00:00:00', '2026-03-16 00:00:00'],
]);

it('covers every named range, and refuses any other', function (): void {
    foreach (TimeRange::PRESETS as $preset) {
        expect(TimeRange::preset($preset)->preset)->toBe($preset)->and(TimeRange::known($preset))->toBeTrue();
    }

    expect(TimeRange::known('sometime'))->toBeFalse()->and(TimeRange::known(null))->toBeFalse();
    expect(fn () => TimeRange::preset('sometime'))->toThrow(ValidationException::class, 'There is no range [sometime]');
    expect(fn () => TimeRange::between('2026-02-01', '2026-01-01'))->toThrow(ValidationException::class);
});

it('saves, lists, changes and unsaves a chart', function (): void {
    $user = user();
    $first = chart('First');
    $ranged = chart('Revenue', REVENUE, 'last_30_days');
    chart('Loose');

    app(SaveChartAction::class)->execute($first, $user);
    $this->travel(1)->minutes();
    app(SaveChartAction::class)->execute($ranged, $user);

    $saved = $first->refresh()->saved_at;
    app(SaveChartAction::class)->execute($first, user('Someone Else'));

    expect(collect(app(ListChartsAction::class)->execute()->items())->pluck('title')->all())->toBe(['Revenue', 'First'])
        ->and(app(ListChartsAction::class)->execute(new ListChartsData(source: 'other'))->items())->toBe([])
        ->and(app(ListChartsAction::class)->execute(sources: [])->items())->toBe([])
        ->and(app(ListChartsAction::class)->execute(sources: ['shop'])->items())->toHaveCount(2)
        ->and($first->refresh()->saved_by)->toBe((string) $user->getAuthIdentifier())
        ->and($first->saved_at?->equalTo($saved))->toBeTrue();

    $changed = app(UpdateChartAction::class)->execute($ranged, new UpdateChartData(title: 'Sales', range: 'this_year'));

    expect($changed->title)->toBe('Sales')->and($changed->range)->toBe('this_year')
        ->and(app(UpdateChartAction::class)->execute($ranged, new UpdateChartData)->title)->toBe('Sales');

    expect(fn () => app(UpdateChartAction::class)->execute($first, new UpdateChartData(range: 'this_year')))->toThrow(ValidationException::class, 'takes no time range');

    // It never had an answer, so unsaving it deletes it.
    app(UnsaveChartAction::class)->execute($first);

    expect(ChartModel::query()->pluck('title')->all())->toEqualCanonicalizing(['Sales', 'Loose']);
});
