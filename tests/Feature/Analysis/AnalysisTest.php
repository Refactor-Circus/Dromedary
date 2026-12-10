<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Laravel\Ai\Responses\Data\ToolCall;
use Laravel\Ai\Tools\Request;
use RefactorCircus\Cortex\Domains\ConcreteAgent\Services\AgentRegistry;
use RefactorCircus\Cortex\Domains\ConcreteAgent\Services\ConcreteAgentOverrides;
use RefactorCircus\Cortex\Facades\Cortex;
use RefactorCircus\Dromedary\Domains\Analysis\Agents\AnalystAgent;
use RefactorCircus\Dromedary\Domains\Analysis\Contracts\Analyst;
use RefactorCircus\Dromedary\Domains\Analysis\Support\RunState;
use RefactorCircus\Dromedary\Domains\Analysis\Tools\DescribeTableTool;
use RefactorCircus\Dromedary\Domains\Analysis\Tools\RunQueryTool;
use RefactorCircus\Dromedary\Domains\Conversation\Enums\AnswerStatus;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\ChartModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\DefinitionModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\TableNoteModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\VerifiedQueryModel;
use RefactorCircus\Dromedary\Domains\Source\Services\SourceRegistry;
use RefactorCircus\Dromedary\Facades\Dromedary;

/**
 * Ask a question as an admin with the analyst scripted, and return the
 * settled answer.
 *
 * @param  array<int, mixed>  $script
 */
function analyse(array $script, string $question = 'How many products are there?'): MessageModel
{
    AnalystAgent::fake($script);

    return Dromedary::ask('shop', $question, admin())->refresh()->load(['steps', 'charts']);
}

/**
 * @param  array<string, mixed>  $arguments
 */
function toolCall(string $tool, array $arguments = []): ToolCall
{
    static $id = 0;

    return new ToolCall('call_'.(++$id), $tool, $arguments);
}

it('registers the analyst with cortex, with locked tools', function (): void {
    $registry = app(AgentRegistry::class);

    expect($registry->has(AnalystAgent::NAME))->toBeTrue()
        ->and($registry->get(AnalystAgent::NAME))->toBe(AnalystAgent::class)
        ->and($registry->supportsToolOverrides(AnalystAgent::NAME))->toBeFalse()
        ->and($registry->describe(AnalystAgent::NAME)['tools_overridable'] ?? null)->toBeFalse();
});

it('holds exactly the four read-only tools', function (): void {
    $names = array_map(fn ($tool) => $tool->name(), [...(new AnalystAgent)->tools()]);

    expect($names)->toBe(['list-tables', 'describe-table', 'run-query', 'render-chart']);
});

it('answers a question by exploring, querying and writing an analysis', function (): void {
    $answer = analyse([
        toolCall('list-tables'),
        toolCall('describe-table', ['table' => 'products']),
        toolCall('run-query', ['query' => 'SELECT COUNT(*) AS n FROM products']),
        'There are 3 products.',
    ]);

    expect($answer->status)->toBe(AnswerStatus::Answered)
        ->and($answer->content)->toBe('There are 3 products.')
        ->and($answer->failure)->toBeNull()
        ->and($answer->usage)->toHaveKeys(['input_tokens', 'output_tokens', 'steps'])
        ->and($answer->usage['steps'])->toBe(3)
        ->and($answer->steps->pluck('tool')->all())->toBe(['list-tables', 'describe-table', 'run-query'])
        ->and($answer->steps->pluck('position')->all())->toBe([1, 2, 3])
        ->and($answer->steps[1]->input)->toBe('products')
        ->and($answer->steps[2]->input)->toBe('SELECT COUNT(*) AS n FROM products')
        ->and($answer->steps[2]->row_count)->toBe(1)
        ->and($answer->steps[2]->error)->toBeNull();
});

it('never stores result rows on a step', function (): void {
    $answer = analyse([toolCall('run-query', ['query' => 'SELECT name FROM products']), 'Done.']);

    $stored = json_encode(DB::table($answer->steps[0]->getTable())->get());

    expect($stored)->not->toContain('Mortise lock')->not->toContain('Exit device');
});

it('hands a rejected statement back to the model as text and carries on', function (): void {
    $answer = analyse([
        toolCall('run-query', ['query' => 'DELETE FROM products']),
        toolCall('run-query', ['query' => 'SELECT nope FROM products']),
        toolCall('run-query', ['query' => 'SELECT COUNT(*) AS n FROM products']),
        'Three.',
    ]);

    expect($answer->status)->toBe(AnswerStatus::Answered)
        ->and($answer->steps[0]->error)->toContain('Query rejected')
        ->and($answer->steps[1]->error)->toContain('Query on [shop] failed')
        ->and($answer->steps[2]->error)->toBeNull()
        ->and(DB::connection('shop')->table('products')->count())->toBe(3);
});

it('records a validation error for a table the source does not offer', function (): void {
    $answer = analyse([toolCall('describe-table', ['table' => 'secrets']), 'No such table.']);

    expect($answer->steps[0]->error)->toContain('has no table [secrets]');
});

it('gives the model the query language, the notes, the knowledge and the conversation so far', function (): void {
    DefinitionModel::query()->create(['source' => 'shop', 'term' => 'Big order', 'slug' => 'big-order', 'meaning' => 'An order over 25000 cents.', 'query' => 'total > 25000']);
    TableNoteModel::query()->create(['source' => 'shop', 'table_name' => 'orders', 'note' => 'One row per order line.']);
    VerifiedQueryModel::query()->create(['source' => 'shop', 'question' => 'How many products are sold?', 'query' => 'SELECT COUNT(*) FROM products']);

    $admin = admin();

    AnalystAgent::fake(['Three products.', 'Still three.']);

    $first = Dromedary::ask('shop', 'How many products are there?', $admin);
    Dromedary::ask('shop', 'And now?', $admin, $first->conversation->uuid);

    AnalystAgent::assertPrompted(function ($prompt): bool {
        $instructions = (string) $prompt->agent->instructions();

        return $prompt->prompt === 'How many products are there?'
            && str_contains($instructions, 'You are a careful data analyst')
            && str_contains($instructions, 'Write SQL for SQLite')
            && str_contains($instructions, 'Order totals are in cents.')
            && str_contains($instructions, 'Big order: An order over 25000 cents.')
            && str_contains($instructions, 'orders: One row per order line.')
            && str_contains($instructions, 'SELECT COUNT(*) FROM products');
    });

    AnalystAgent::assertPrompted(fn ($prompt): bool => $prompt->prompt === 'And now?');
});

it('runs with a prompt published in cortex, and still appends the briefing', function (): void {
    Cortex::agents();

    $overrides = app(ConcreteAgentOverrides::class);

    $agent = Mockery::mock($overrides)->makePartial();
    $agent->shouldReceive('instructionsFor')->with(AnalystAgent::NAME)->andReturn('You are the house analyst.');
    app()->instance(ConcreteAgentOverrides::class, $agent);

    expect((new AnalystAgent(briefing: '## This source: Shop'))->instructions())
        ->toBe("You are the house analyst.\n\n## This source: Shop");
});

it('cuts what the model sees to the row and byte limits, and says so', function (): void {
    config()->set('dromedary.limits.model_rows', 2);

    AnalystAgent::fake(function () {
        static $step = 0;

        return $step++ === 0 ? toolCall('run-query', ['query' => 'SELECT id FROM orders ORDER BY id']) : 'Done.';
    });

    $run = new RunState(
        app(SourceRegistry::class)->find('shop'),
        Dromedary::ask('shop', 'Orders?', admin()),
        15,
        CarbonImmutable::now()->addMinute(),
    );

    $tool = app()->make(RunQueryTool::class, ['run' => $run]);
    $output = json_decode($tool->handle(new Request(['query' => 'SELECT id FROM orders ORDER BY id'])), true);

    expect($output['row_count'])->toBe(4)
        ->and($output['rows_shown'])->toBe(2)
        ->and($output['truncated'])->toBeTrue()
        ->and($output['rows'])->toBe([['id' => 1], ['id' => 2]]);
});

it('shares only aggregates with the model when the source does not share rows', function (): void {
    config()->set('dromedary.sources.shop.share_rows', false);

    Dromedary::fake();

    $source = app(SourceRegistry::class)->find('shop');
    $run = new RunState($source, Dromedary::ask('shop', 'x', admin()), 15, CarbonImmutable::now()->addMinute());

    $statement = app()->make(RunQueryTool::class, ['run' => $run]);
    $describe = app()->make(DescribeTableTool::class, ['run' => $run]);

    $rows = $statement->handle(new Request(['query' => 'SELECT name, price FROM products']));
    $aggregate = $statement->handle(new Request(['query' => 'SELECT COUNT(*) AS n, MAX(price) AS top FROM products']));
    $described = $describe->handle(new Request(['table' => 'products']));

    expect($rows)->not->toContain('Mortise lock')->toContain('"row_count":3')
        ->and(json_decode($aggregate, true)['rows'])->toBe([['n' => 3, 'top' => 30000]])
        ->and($described)->not->toContain('Mortise lock')->toContain('"name":"price"');
});

it('never shows the model a hidden column', function (): void {
    $answer = analyse([
        toolCall('describe-table', ['table' => 'customers']),
        toolCall('run-query', ['query' => 'SELECT email FROM customers']),
        'I cannot see emails.',
    ]);

    expect($answer->steps[1]->error)->toContain('column [customers.email] is not available');

    $run = new RunState(
        app(SourceRegistry::class)->find('shop'), $answer, 15, CarbonImmutable::now()->addMinute(),
    );

    $described = app()->make(DescribeTableTool::class, ['run' => $run])
        ->handle(new Request(['table' => 'customers']));

    expect($described)->toContain('Ada Lovelace')->not->toContain('email')->not->toContain('ada@example.com');
});

it('stores a chart with the query behind it', function (): void {
    $spec = ['mark' => 'bar', 'encoding' => ['x' => ['field' => 'line', 'type' => 'nominal'], 'y' => ['field' => 'revenue', 'type' => 'quantitative']]];

    $answer = analyse([
        toolCall('render-chart', [
            'title' => 'Revenue by line',
            'query' => 'SELECT p.line, SUM(o.total) AS revenue FROM orders o JOIN products p ON p.id = o.product_id GROUP BY p.line',
            'spec' => json_encode($spec),
        ]),
        'Locks lead.',
    ]);

    $chart = $answer->charts->sole();

    expect($chart)->toBeInstanceOf(ChartModel::class)
        ->and($chart->title)->toBe('Revenue by line')
        ->and($chart->source)->toBe('shop')
        ->and($chart->spec)->toBe($spec)
        ->and($chart->query)->toContain('SUM(o.total)')
        ->and($answer->steps[0]->tool)->toBe('render-chart')
        ->and($answer->steps[0]->input)->toBe('Revenue by line')
        ->and($answer->steps[0]->row_count)->toBe(3);
});

it('refuses a chart spec that carries data, loads, links or computes', function (array $spec, string $reason): void {
    $answer = analyse([
        toolCall('render-chart', ['title' => 'Chart', 'query' => 'SELECT line, price FROM products', 'spec' => json_encode($spec)]),
        'No chart.',
    ]);

    expect($answer->charts)->toHaveCount(0)
        ->and($answer->steps[0]->error)->toContain($reason);
})->with([
    'inline data' => [['mark' => 'bar', 'encoding' => [], 'data' => ['values' => [['a' => 1]]]], 'may not have [data]'],
    'a data url' => [['mark' => 'bar', 'encoding' => ['x' => ['field' => 'a']], 'layer' => [['mark' => 'bar', 'data' => ['url' => 'https://example.com/x.json']]]], 'may not have [data]'],
    'datasets' => [['mark' => 'bar', 'encoding' => [], 'datasets' => ['x' => []]], 'may not have [datasets]'],
    'params' => [['mark' => 'bar', 'encoding' => [], 'params' => [['name' => 'p', 'expr' => '1']]], 'may not have [params]'],
    'a transform' => [['mark' => 'bar', 'encoding' => [], 'transform' => [['calculate' => 'datum.a * 2', 'as' => 'b']]], 'may not have [transform]'],
    'a link' => [['mark' => 'bar', 'encoding' => ['href' => ['field' => 'url']]], 'may not have [href]'],
    'an unknown mark' => [['mark' => 'image', 'encoding' => ['x' => ['field' => 'line']]], 'mark must be one of'],
    'no encoding' => [['mark' => 'bar'], 'needs an encoding'],
    'a list' => [[1, 2], 'must be a Vega-Lite object'],
]);

it('refuses a chart whose query the guard refuses', function (): void {
    $answer = analyse([
        toolCall('render-chart', ['title' => 'Chart', 'query' => 'SELECT value FROM secrets', 'spec' => json_encode(['mark' => 'bar', 'encoding' => ['x' => ['field' => 'value']]])]),
        'No chart.',
    ]);

    expect($answer->charts)->toHaveCount(0)
        ->and($answer->steps[0]->error)->toContain('table [secrets] is not available');
});

it('fails the answer when the analysis uses all its steps', function (): void {
    config()->set('dromedary.limits.max_steps', 2);

    $answer = analyse([
        toolCall('list-tables'),
        toolCall('list-tables'),
        toolCall('list-tables'),
        'Too late.',
    ]);

    expect($answer->status)->toBe(AnswerStatus::Failed)
        ->and($answer->failure)->toContain('used all 2 of its steps')
        ->and($answer->steps)->toHaveCount(2);
});

it('fails the answer when the deadline passes', function (): void {
    config()->set('dromedary.limits.deadline_seconds', 60);

    AnalystAgent::fake(function () {
        static $step = 0;

        if ($step++ === 0) {
            return toolCall('list-tables');
        }

        $this->travel(5)->minutes();

        return $step === 2 ? toolCall('list-tables') : 'Too late.';
    });

    $answer = Dromedary::ask('shop', 'Slow?', admin())->refresh();

    expect($answer->status)->toBe(AnswerStatus::Failed)
        ->and($answer->failure)->toContain('ran out of time');
});

it('fails the answer and reports the exception when the provider throws', function (): void {
    Exceptions::fake();

    AnalystAgent::fake(fn () => throw new RuntimeException('provider is down'));

    $answer = Dromedary::ask('shop', 'Hello?', admin())->refresh();

    expect($answer->status)->toBe(AnswerStatus::Failed)
        ->and($answer->failure)->toBe('The analysis failed: provider is down');

    Exceptions::assertReported(RuntimeException::class);
});

it('fails the answer when the analyst says nothing', function (): void {
    $answer = analyse(['']);

    expect($answer->status)->toBe(AnswerStatus::Failed)
        ->and($answer->failure)->toBe('The analysis ended without an answer.');
});

it('stops at the next step once the answer is cancelled', function (): void {
    AnalystAgent::fake(function () {
        static $step = 0;

        if ($step++ === 0) {
            return toolCall('list-tables');
        }

        if ($step === 2) {
            MessageModel::query()->whereNotNull('status')->update(['status' => AnswerStatus::Cancelled]);

            return toolCall('run-query', ['query' => 'SELECT 1 AS one']);
        }

        return 'Ignored.';
    });

    $answer = Dromedary::ask('shop', 'Cancel me', admin())->refresh()->load('steps');

    expect($answer->status)->toBe(AnswerStatus::Cancelled)
        ->and($answer->content)->toBeNull()
        ->and($answer->steps)->toHaveCount(1);
});

it('answers only a pending answer', function (): void {
    $answer = analyse(['First.']);

    AnalystAgent::fake(['Second.']);
    app(Analyst::class)->answer($answer);

    expect($answer->refresh()->content)->toBe('First.');
});
