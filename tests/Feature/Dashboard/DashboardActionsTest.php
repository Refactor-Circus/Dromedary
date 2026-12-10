<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Dromedary\Domains\Dashboard\Actions\CreateDashboardAction;
use RefactorCircus\Dromedary\Domains\Dashboard\Actions\DeleteDashboardAction;
use RefactorCircus\Dromedary\Domains\Dashboard\Actions\ListDashboardsAction;
use RefactorCircus\Dromedary\Domains\Dashboard\Actions\PinChartAction;
use RefactorCircus\Dromedary\Domains\Dashboard\Actions\ShowChartAction;
use RefactorCircus\Dromedary\Domains\Dashboard\Actions\ShowDashboardAction;
use RefactorCircus\Dromedary\Domains\Dashboard\Actions\StoreChartAction;
use RefactorCircus\Dromedary\Domains\Dashboard\Actions\UnpinChartAction;
use RefactorCircus\Dromedary\Domains\Dashboard\Actions\UpdateDashboardAction;
use RefactorCircus\Dromedary\Domains\Dashboard\Data\CreateDashboardData;
use RefactorCircus\Dromedary\Domains\Dashboard\Data\ListDashboardsData;
use RefactorCircus\Dromedary\Domains\Dashboard\Data\PinChartData;
use RefactorCircus\Dromedary\Domains\Dashboard\Data\StoreChartData;
use RefactorCircus\Dromedary\Domains\Dashboard\Data\UpdateDashboardData;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\ChartModel;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\DashboardModel;

function chart(string $title = 'Prices', string $query = 'SELECT name, price FROM products ORDER BY id', string $source = 'shop'): ChartModel
{
    return app(StoreChartAction::class)->execute(new StoreChartData(
        $source,
        $title,
        ['mark' => 'bar', 'encoding' => ['x' => ['field' => 'name'], 'y' => ['field' => 'price']]],
        $query,
    ));
}

function board(string $name = 'Sales', string $source = 'shop'): DashboardModel
{
    return app(CreateDashboardAction::class)->execute(new CreateDashboardData($source, $name));
}

it('shows a chart with the rows its query returns now', function (): void {
    $rendered = app(ShowChartAction::class)->execute(chart());

    expect($rendered->error)->toBeNull()
        ->and($rendered->columns)->toBe(['name', 'price'])
        ->and($rendered->rows)->toHaveCount(3)
        ->and($rendered->rows[0])->toBe(['name' => 'Mortise lock', 'price' => 12000])
        ->and($rendered->truncated)->toBeFalse();
});

it('caches a chart\'s rows for the dashboard ttl', function (): void {
    config()->set('dromedary.dashboards.ttl', 300);
    $chart = chart();

    app(ShowChartAction::class)->execute($chart);
    DB::connection('shop')->table('products')->insert(['name' => 'Hinge', 'line' => 'hinges', 'price' => 500]);

    expect(app(ShowChartAction::class)->execute($chart)->rows)->toHaveCount(3);

    $this->travel(301)->seconds();

    expect(app(ShowChartAction::class)->execute($chart)->rows)->toHaveCount(4);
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

it('creates, renames, lists, shows and deletes a dashboard', function (): void {
    $sales = board('Sales');
    board('Catalog');

    expect($sales->source)->toBe('shop')
        ->and(app(UpdateDashboardAction::class)->execute($sales, new UpdateDashboardData('Revenue'))->name)->toBe('Revenue');

    $page = app(ListDashboardsAction::class)->execute(new ListDashboardsData(source: 'shop'));

    expect(collect($page->items())->pluck('name')->all())->toBe(['Catalog', 'Revenue'])
        ->and(app(ListDashboardsAction::class)->execute(new ListDashboardsData(source: 'other'))->items())->toBe([])
        ->and(app(ShowDashboardAction::class)->execute($sales)->relationLoaded('charts'))->toBeTrue();

    $chart = chart();
    app(PinChartAction::class)->execute($sales, new PinChartData($chart->uuid));
    app(DeleteDashboardAction::class)->execute($sales);

    expect(DashboardModel::query()->pluck('name')->all())->toBe(['Catalog'])
        ->and(ChartModel::query()->count())->toBe(1);
});

it('refuses a dashboard for a source nobody configured', function (): void {
    try {
        board('Nope', 'warehouse');
        $this->fail('The source should have been refused.');
    } catch (ValidationException $exception) {
        expect(array_keys($exception->errors()))->toBe(['source']);
    }
});

it('pins charts in order, once each, and unpins them', function (): void {
    $dashboard = board();
    $first = chart('First');
    $second = chart('Second');

    app(PinChartAction::class)->execute($dashboard, new PinChartData($first->uuid));
    app(PinChartAction::class)->execute($dashboard, new PinChartData($second->uuid));
    $pinned = app(PinChartAction::class)->execute($dashboard, new PinChartData($first->uuid));

    expect($pinned->charts->pluck('title')->all())->toBe(['First', 'Second'])
        ->and($pinned->charts->pluck('pivot.position')->all())->toBe([1, 2]);

    $left = app(UnpinChartAction::class)->execute($dashboard, $first);

    expect($left->charts->pluck('title')->all())->toBe(['Second'])
        ->and(ChartModel::query()->count())->toBe(2);
});

it('pins only a chart of the dashboard\'s source', function (Closure $chart): void {
    config()->set('dromedary.sources.other', ['connection' => 'shop']);

    try {
        app(PinChartAction::class)->execute(board(), new PinChartData($chart()));
        $this->fail('The chart should have been refused.');
    } catch (ValidationException $exception) {
        expect(array_keys($exception->errors()))->toBe(['chart']);
    }
})->with([
    'another source' => [fn (): string => chart(source: 'other')->uuid],
    'no such chart' => [fn (): string => '0193a5b0-0000-7000-8000-000000000000'],
]);
