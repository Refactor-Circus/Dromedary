<?php

declare(strict_types=1);

use Illuminate\JsonSchema\JsonSchemaTypeFactory;
use Laravel\Ai\Responses\Data\ToolCall;
use Laravel\Mcp\Server\Registrar;
use RefactorCircus\Dromedary\Domains\Analysis\Agents\AnalystAgent;
use RefactorCircus\Dromedary\Domains\Chart\Mcp\Tools\ListChartsTool;
use RefactorCircus\Dromedary\Domains\Chart\Mcp\Tools\SaveAnswerResultTool;
use RefactorCircus\Dromedary\Domains\Chart\Mcp\Tools\SaveChartTool;
use RefactorCircus\Dromedary\Domains\Chart\Mcp\Tools\ShowChartTool;
use RefactorCircus\Dromedary\Domains\Chart\Mcp\Tools\UnsaveChartTool;
use RefactorCircus\Dromedary\Domains\Chart\Mcp\Tools\UpdateChartTool;
use RefactorCircus\Dromedary\Domains\Conversation\Mcp\Tools\AskQuestionTool;
use RefactorCircus\Dromedary\Domains\Conversation\Mcp\Tools\CancelAnswerTool;
use RefactorCircus\Dromedary\Domains\Conversation\Mcp\Tools\DeleteConversationTool;
use RefactorCircus\Dromedary\Domains\Conversation\Mcp\Tools\ListConversationsTool;
use RefactorCircus\Dromedary\Domains\Conversation\Mcp\Tools\ShowAnswerTool;
use RefactorCircus\Dromedary\Domains\Conversation\Mcp\Tools\ShowConversationTool;
use RefactorCircus\Dromedary\Domains\Conversation\Mcp\Tools\VerifyAnswerTool;
use RefactorCircus\Dromedary\Domains\Conversation\Models\ConversationModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools\CreateDefinitionTool;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools\CreateTableNoteTool;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools\CreateVerifiedQueryTool;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools\DeleteDefinitionTool;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools\DeleteTableNoteTool;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools\DeleteVerifiedQueryTool;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools\ListDefinitionsTool;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools\ListTableNotesTool;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools\ListVerifiedQueriesTool;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools\ShowDefinitionTool;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools\ShowVerifiedQueryTool;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools\UpdateDefinitionTool;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools\UpdateTableNoteTool;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools\UpdateVerifiedQueryTool;
use RefactorCircus\Dromedary\Domains\Source\Mcp\Tools\ListSourcesTool;
use RefactorCircus\Dromedary\Domains\Source\Mcp\Tools\ShowSourceTool;
use RefactorCircus\Dromedary\Facades\Dromedary;
use RefactorCircus\Dromedary\Mcp\DromedaryServer;
use RefactorCircus\Keystone\Testing\FakePermissions;

/**
 * The structured payload of a tool call that succeeded.
 *
 * @param  class-string  $tool
 * @param  array<string, mixed>  $arguments
 * @return array<string, mixed>
 */
function tool(string $tool, array $arguments = []): array
{
    $response = mcpTool($tool, $arguments)->assertOk();

    return (fn (): array => (array) ($this->response->toArray()['result']['structuredContent'] ?? []))->call($response);
}

it('serves one tool per api operation, each with an output schema', function (): void {
    // Every route but the history, which Keen serves and gives its own tool.
    $routes = array_filter(array_keys(app('router')->getRoutes()->getRoutesByName()), fn (string $name): bool => str_starts_with($name, 'dromedary.') && $name !== 'dromedary.history.index');

    expect(DromedaryServer::TOOLS)->toHaveCount(29)
        ->and($routes)->toHaveCount(29)
        ->and(parityGaps())->toBe([]);

    foreach (DromedaryServer::TOOLS as $tool) {
        expect(app($tool)->outputSchema(new JsonSchemaTypeFactory))->not->toBe([], $tool.' declares no output schema.');
    }
});

it('serves web mcp behind auth by default, and no local mcp outside APP_ENV=local', function (): void {
    expect(app(Registrar::class)->getWebServer('mcp/dromedary'))->not->toBeNull()
        ->and(config('dromedary.mcp.web.middleware'))->toBe(['api', 'auth:api'])
        ->and(app(Registrar::class)->getLocalServer('dromedary'))->toBeNull();
});

it('refuses guests', function (): void {
    mcpTool(ListSourcesTool::class)->assertHasErrors();
    mcpTool(AskQuestionTool::class, ['source' => 'shop', 'question' => 'Hello?'])->assertHasErrors();

    expect(ConversationModel::query()->count())->toBe(0);
});

it('lets an agent list sources, ask, poll and read the answer', function (): void {
    $this->actingAs(admin());

    AnalystAgent::fake([new ToolCall('c1', 'run-query', ['query' => 'SELECT COUNT(*) AS n FROM products']), 'There are 3 products.']);

    expect(tool(ListSourcesTool::class)['data'])->toBe([['key' => 'shop', 'label' => 'Shop', 'share_rows' => true, 'driver' => 'database']])
        ->and(tool(ShowSourceTool::class, ['source' => 'shop'])['data']['language'])->toBe('SQLite');

    $asked = tool(AskQuestionTool::class, ['source' => 'shop', 'question' => 'How many products?'])['data'];
    $answer = tool(ShowAnswerTool::class, ['answer' => $asked['id']])['data'];

    expect($answer['status'])->toBe('answered')
        ->and($answer['content'])->toBe('There are 3 products.')
        ->and($answer['steps'][0]['input'])->toBe('SELECT COUNT(*) AS n FROM products');

    expect(tool(ListConversationsTool::class)['data'])->toHaveCount(1)
        ->and(tool(ShowConversationTool::class, ['conversation' => $asked['conversation']])['data']['messages'])->toHaveCount(2)
        ->and(tool(VerifyAnswerTool::class, ['answer' => $asked['id']])['data']['query'])->toBe('SELECT COUNT(*) AS n FROM products');

    mcpTool(CancelAnswerTool::class, ['answer' => $asked['id']])->assertHasErrors();

    expect(tool(DeleteConversationTool::class, ['conversation' => $asked['conversation']]))->toBe(['deleted' => true])
        ->and(ConversationModel::query()->count())->toBe(0);
});

it('answers validation, unknown records and unknown sources as errors', function (): void {
    $this->actingAs(admin());
    Dromedary::fake();

    mcpTool(AskQuestionTool::class, ['source' => 'shop'])->assertHasErrors();
    mcpTool(AskQuestionTool::class, ['source' => 'warehouse', 'question' => 'Hello?'])->assertHasErrors();
    mcpTool(ShowAnswerTool::class, ['answer' => 'nope'])->assertHasErrors(['Not found.']);
    mcpTool(ShowSourceTool::class, ['source' => 'warehouse'])->assertHasErrors();
    mcpTool(CreateDefinitionTool::class, ['source' => 'shop', 'term' => 'Bad', 'meaning' => 'x', 'query' => 'DELETE FROM orders'])->assertHasErrors();
});

it('rate limits asking per person', function (): void {
    config()->set('dromedary.limits.asks_per_minute', 1);
    Dromedary::fake();
    $this->actingAs(admin());

    mcpTool(AskQuestionTool::class, ['source' => 'shop', 'question' => 'Once?'])->assertOk();
    mcpTool(AskQuestionTool::class, ['source' => 'shop', 'question' => 'Twice?'])->assertHasErrors(['Too many questions; wait a minute and ask again.']);
});

it('manages knowledge', function (): void {
    $this->actingAs(admin());

    $definition = tool(CreateDefinitionTool::class, ['source' => 'shop', 'term' => 'Big order', 'meaning' => 'Over 25000 cents.'])['data'];

    expect($definition['slug'])->toBe('big-order')
        ->and(tool(ListDefinitionsTool::class, ['source' => 'shop'])['data'])->toHaveCount(1)
        ->and(tool(ShowDefinitionTool::class, ['definition' => $definition['id']])['data']['term'])->toBe('Big order')
        ->and(tool(UpdateDefinitionTool::class, ['definition' => $definition['id'], 'meaning' => 'Large.'])['data']['meaning'])->toBe('Large.')
        ->and(tool(DeleteDefinitionTool::class, ['definition' => $definition['id']]))->toBe(['deleted' => true]);

    $query = tool(CreateVerifiedQueryTool::class, ['source' => 'shop', 'question' => 'Orders?', 'query' => 'SELECT COUNT(*) FROM orders'])['data'];

    expect(tool(ListVerifiedQueriesTool::class, ['source' => 'shop'])['data'])->toHaveCount(1)
        ->and(tool(ShowVerifiedQueryTool::class, ['verified_query' => $query['id']])['data']['question'])->toBe('Orders?')
        ->and(tool(UpdateVerifiedQueryTool::class, ['verified_query' => $query['id'], 'question' => 'How many orders?'])['data']['question'])->toBe('How many orders?')
        ->and(tool(DeleteVerifiedQueryTool::class, ['verified_query' => $query['id']]))->toBe(['deleted' => true]);

    $note = tool(CreateTableNoteTool::class, ['source' => 'shop', 'table' => 'orders', 'note' => 'One row per line.'])['data'];

    expect(tool(ListTableNotesTool::class, ['source' => 'shop'])['data'])->toHaveCount(1)
        ->and(tool(UpdateTableNoteTool::class, ['table_note' => $note['id'], 'note' => 'In cents.'])['data']['note'])->toBe('In cents.')
        ->and(tool(DeleteTableNoteTool::class, ['table_note' => $note['id']]))->toBe(['deleted' => true]);
});

it('shows, saves, lists, changes and unsaves charts', function (): void {
    $admin = admin();
    $this->actingAs($admin);

    AnalystAgent::fake([
        new ToolCall('c1', 'render-chart', ['title' => 'Revenue', 'query' => 'SELECT SUM(total) AS revenue FROM orders WHERE ordered_on >= :from AND ordered_on < :to', 'range' => 'all_time', 'spec' => json_encode(['mark' => 'bar', 'encoding' => ['y' => ['field' => 'revenue']]])]),
        'A chart.',
    ]);

    $chart = Dromedary::ask('shop', 'Chart?', $admin)->charts()->sole();

    expect(tool(ShowChartTool::class, ['chart' => $chart->uuid])['data'])->toMatchArray(['range' => 'all_time', 'saved' => false])
        ->and(tool(ShowChartTool::class, ['chart' => $chart->uuid, 'from' => '2026-01-11', 'to' => '2026-02-01'])['data']['result']['rows'])->toBe([['revenue' => 38000]])
        ->and(tool(ListChartsTool::class)['data'])->toBe([])
        ->and(tool(SaveChartTool::class, ['chart' => $chart->uuid])['data']['saved'])->toBeTrue()
        ->and(tool(ListChartsTool::class)['data'][0]['title'])->toBe('Revenue')
        ->and(tool(UpdateChartTool::class, ['chart' => $chart->uuid, 'title' => 'Sales', 'range' => 'this_year'])['data'])->toMatchArray(['title' => 'Sales', 'range' => 'this_year'])
        ->and(tool(UnsaveChartTool::class, ['chart' => $chart->uuid])['data']['saved'])->toBeFalse();
});

it('saves an answer\'s result as a table', function (): void {
    $admin = admin();
    $this->actingAs($admin);

    AnalystAgent::fake([new ToolCall('c1', 'run-query', ['query' => 'SELECT COUNT(*) AS n FROM products']), 'Three.']);

    $answer = Dromedary::ask('shop', 'How many products?', $admin);
    $saved = tool(SaveAnswerResultTool::class, ['answer' => $answer->uuid])['data'];

    expect($saved)->toMatchArray(['title' => 'How many products?', 'spec' => ['display' => 'table'], 'saved' => true])
        ->and(tool(ShowChartTool::class, ['chart' => $saved['id']])['data']['result']['rows'])->toBe([['n' => 3]]);
});

it('checks the same policies as the api', function (): void {
    $permissions = FakePermissions::install();
    $grace = member('Grace Hopper', $permissions);

    Dromedary::fake();
    $theirs = Dromedary::ask('shop', 'Mine', $grace);

    $this->actingAs(member('Alan Turing', $permissions));

    mcpTool(ShowAnswerTool::class, ['answer' => $theirs->uuid])->assertHasErrors(['Unauthorized.']);
    mcpTool(ShowConversationTool::class, ['conversation' => $theirs->conversation->uuid])->assertHasErrors(['Unauthorized.']);
    mcpTool(CreateDefinitionTool::class, ['source' => 'shop', 'term' => 'x', 'meaning' => 'x'])->assertHasErrors(['Unauthorized.']);

    expect(tool(ListConversationsTool::class)['data'])->toBe([]);
});
