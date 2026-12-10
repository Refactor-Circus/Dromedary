<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Queue;
use Laravel\Ai\Responses\Data\ToolCall;
use RefactorCircus\Dromedary\Domains\Analysis\Agents\AnalystAgent;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\ChartModel;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\DashboardModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\DefinitionModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\TableNoteModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\VerifiedQueryModel;
use RefactorCircus\Dromedary\Facades\Dromedary;
use RefactorCircus\Dromedary\Support\Authorization\DromedaryAbilities;
use RefactorCircus\Keystone\Testing\FakePermissions;

const API = '/api/dromedary';

/**
 * An answered question with a step and a chart, asked by the given user.
 */
function answered(Authenticatable $user): MessageModel
{
    AnalystAgent::fake([
        new ToolCall('c1', 'run-query', ['query' => 'SELECT COUNT(*) AS n FROM products']),
        new ToolCall('c2', 'render-chart', ['title' => 'Prices', 'query' => 'SELECT name, price FROM products', 'spec' => json_encode(['mark' => 'bar', 'encoding' => ['x' => ['field' => 'name'], 'y' => ['field' => 'price']]])]),
        'There are 3 products.',
    ]);

    return Dromedary::ask('shop', 'How many products?', $user)->refresh();
}

it('answers guests 401 on every route', function (string $method, string $uri): void {
    $this->json($method, API.$uri)->assertUnauthorized();
})->with([
    ['GET', '/sources'], ['GET', '/sources/shop'], ['GET', '/conversations'], ['POST', '/conversations'],
    ['GET', '/conversations/x'], ['DELETE', '/conversations/x'], ['GET', '/answers/x'], ['POST', '/answers/x/cancel'],
    ['POST', '/answers/x/verify'], ['GET', '/sources/shop/definitions'], ['POST', '/sources/shop/definitions'],
    ['GET', '/definitions/x'], ['PATCH', '/definitions/x'], ['DELETE', '/definitions/x'],
    ['GET', '/sources/shop/verified-queries'], ['POST', '/sources/shop/verified-queries'], ['GET', '/verified-queries/x'],
    ['PATCH', '/verified-queries/x'], ['DELETE', '/verified-queries/x'], ['GET', '/sources/shop/table-notes'],
    ['POST', '/sources/shop/table-notes'], ['PATCH', '/table-notes/x'], ['DELETE', '/table-notes/x'], ['GET', '/charts/x'],
    ['GET', '/dashboards'], ['POST', '/dashboards'], ['GET', '/dashboards/x'], ['PATCH', '/dashboards/x'],
    ['DELETE', '/dashboards/x'], ['POST', '/dashboards/x/charts'], ['DELETE', '/dashboards/x/charts/y'],
]);

it('lists and shows sources to those who may query them', function (): void {
    $permissions = FakePermissions::install();

    $this->actingAs(member('Grace Hopper', $permissions));

    $this->getJson(API.'/sources')->assertOk()->assertExactJson(['data' => [['key' => 'shop', 'label' => 'Shop', 'share_rows' => true, 'driver' => 'database']]]);

    $shown = $this->getJson(API.'/sources/shop')->assertOk()->json('data');

    expect($shown['language'])->toBe('SQLite')->and($shown['driver'])->toBe('database')
        ->and(collect($shown['tables'])->pluck('name')->all())->toEqualCanonicalizing(['customers', 'orders', 'products'])
        ->and(json_encode($shown))->not->toContain('email')->not->toContain('secrets');

    $this->getJson(API.'/sources/warehouse')->assertNotFound();

    $this->actingAs(user('No Abilities'));

    $this->getJson(API.'/sources')->assertOk()->assertExactJson(['data' => []]);
    $this->getJson(API.'/sources/shop')->assertForbidden();
});

it('asks a question, answers 202 with the pending answer, and shows it settled', function (): void {
    $this->actingAs(admin());

    AnalystAgent::fake([new ToolCall('c1', 'run-query', ['query' => 'SELECT COUNT(*) AS n FROM products']), 'There are 3 products.']);

    $asked = $this->postJson(API.'/conversations', ['source' => 'shop', 'question' => 'How many products?'])->assertStatus(202)->json('data');

    expect($asked['role'])->toBe('assistant')
        ->and($asked['conversation'])->toBeString();

    $answer = $this->getJson(API.'/answers/'.$asked['id'])->assertOk()->json('data');

    expect($answer['status'])->toBe('answered')
        ->and($answer['content'])->toBe('There are 3 products.')
        ->and($answer['verified'])->toBeFalse()
        ->and($answer['steps'])->toHaveCount(1)
        ->and($answer['steps'][0])->toMatchArray(['position' => 1, 'tool' => 'run-query', 'input' => 'SELECT COUNT(*) AS n FROM products', 'row_count' => 1, 'error' => null])
        ->and($answer['charts'])->toBe([]);

    $conversation = $this->getJson(API.'/conversations/'.$asked['conversation'])->assertOk()->json('data');

    expect($conversation['title'])->toBe('How many products?')
        ->and(array_column($conversation['messages'], 'role'))->toBe(['user', 'assistant'])
        ->and($conversation['messages'][1]['steps'])->toHaveCount(1);

    $this->getJson(API.'/conversations')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $asked['conversation'])
        ->assertJsonStructure(['meta' => ['per_page', 'next_cursor']]);
});

it('validates asking, with errors keyed by field', function (array $input, string $field): void {
    Dromedary::fake();
    $this->actingAs(admin());

    $this->postJson(API.'/conversations', $input)->assertUnprocessable()->assertJsonValidationErrors([$field]);
})->with([
    'no question' => [['source' => 'shop'], 'question'],
    'no source' => [['question' => 'Hello?'], 'source'],
    'an unknown source' => [['source' => 'warehouse', 'question' => 'Hello?'], 'source'],
    'a conversation that is not a uuid' => [['source' => 'shop', 'question' => 'Hello?', 'conversation' => 'abc'], 'conversation'],
]);

it('forbids asking without the query ability', function (): void {
    FakePermissions::install();
    $this->actingAs(user('No Abilities'));

    $this->postJson(API.'/conversations', ['source' => 'shop', 'question' => 'Hello?'])->assertForbidden();
});

it('rate limits asking per person', function (): void {
    config()->set('dromedary.limits.asks_per_minute', 2);
    Dromedary::fake();
    $this->actingAs(admin());

    $ask = fn () => $this->postJson(API.'/conversations', ['source' => 'shop', 'question' => 'Again?']);

    $ask()->assertStatus(202);
    $ask()->assertStatus(202);
    $ask()->assertTooManyRequests();
});

it('keeps conversations, answers and their charts to their owner', function (): void {
    $permissions = FakePermissions::install();
    $grace = member('Grace Hopper', $permissions);
    $answer = answered($grace);
    $chart = $answer->charts()->sole();

    $this->actingAs(member('Alan Turing', $permissions));

    $this->getJson(API.'/conversations')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson(API.'/conversations/'.$answer->conversation->uuid)->assertForbidden();
    $this->deleteJson(API.'/conversations/'.$answer->conversation->uuid)->assertForbidden();
    $this->getJson(API.'/answers/'.$answer->uuid)->assertForbidden();
    $this->postJson(API.'/answers/'.$answer->uuid.'/cancel')->assertForbidden();
    $this->getJson(API.'/charts/'.$chart->uuid)->assertForbidden();

    $this->actingAs($grace);

    $this->getJson(API.'/answers/'.$answer->uuid)->assertOk()->assertJsonCount(1, 'data.charts');
    $this->getJson(API.'/charts/'.$chart->uuid)->assertOk()
        ->assertJsonPath('data.title', 'Prices')
        ->assertJsonPath('data.result.columns', ['name', 'price'])
        ->assertJsonCount(3, 'data.result.rows')
        ->assertJsonPath('data.error', null);
    $this->getJson(API.'/answers/'.$answer->question()->uuid)->assertNotFound();
    $this->getJson(API.'/answers/nope')->assertNotFound();
});

it('lets whoever holds view-any read and delete anyone\'s conversation', function (): void {
    $permissions = FakePermissions::install();
    $answer = answered(member('Grace Hopper', $permissions));
    $admin = user('Ada Lovelace');

    foreach (array_keys(DromedaryAbilities::ABILITIES) as $ability) {
        $permissions->grant($admin, $ability);
    }

    $this->actingAs($admin);

    $this->getJson(API.'/conversations')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(API.'/conversations/'.$answer->conversation->uuid)->assertOk();
    $this->deleteJson(API.'/conversations/'.$answer->conversation->uuid)->assertNoContent();

    expect(MessageModel::query()->count())->toBe(0);
});

it('cancels a pending answer and refuses a settled one', function (): void {
    config()->set('dromedary.queue.sync', false);
    Queue::fake();
    $admin = admin();
    $this->actingAs($admin);

    $pending = Dromedary::ask('shop', 'Pending?', $admin);

    $this->postJson(API.'/answers/'.$pending->uuid.'/cancel')->assertOk()->assertJsonPath('data.status', 'cancelled');
    $this->postJson(API.'/answers/'.$pending->uuid.'/cancel')->assertUnprocessable()->assertJsonValidationErrors(['answer']);
});

it('verifies an answer for those who manage knowledge', function (): void {
    $permissions = FakePermissions::install();
    $grace = member('Grace Hopper', $permissions);
    $answer = answered($grace);

    $this->actingAs($grace);
    $this->postJson(API.'/answers/'.$answer->uuid.'/verify')->assertForbidden();

    $permissions->grant($grace, 'dromedary.knowledge.manage');

    $this->postJson(API.'/answers/'.$answer->uuid.'/verify')->assertCreated()
        ->assertJsonPath('data.question', 'How many products?')
        ->assertJsonPath('data.query', 'SELECT COUNT(*) AS n FROM products');

    $this->getJson(API.'/answers/'.$answer->uuid)->assertJsonPath('data.verified', true);
    $this->postJson(API.'/answers/'.$answer->uuid.'/verify')->assertUnprocessable()->assertJsonValidationErrors(['answer']);
});

it('manages definitions', function (): void {
    $this->actingAs(admin());

    $id = $this->postJson(API.'/sources/shop/definitions', ['term' => 'Big order', 'meaning' => 'Over 25000 cents.', 'query' => 'SELECT id FROM orders WHERE total > 25000'])
        ->assertCreated()->assertJsonPath('data.slug', 'big-order')->json('data.id');

    $this->postJson(API.'/sources/shop/definitions', ['term' => 'Bad', 'meaning' => 'x', 'query' => 'DELETE FROM orders'])->assertUnprocessable()->assertJsonValidationErrors(['query']);
    $this->postJson(API.'/sources/shop/definitions', ['meaning' => 'x'])->assertUnprocessable()->assertJsonValidationErrors(['term']);
    $this->postJson(API.'/sources/warehouse/definitions', ['term' => 'x', 'meaning' => 'x'])->assertNotFound();

    $this->getJson(API.'/sources/shop/definitions')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.term', 'Big order');
    $this->getJson(API.'/definitions/'.$id)->assertOk()->assertJsonPath('data.source', 'shop');
    $this->patchJson(API.'/definitions/'.$id, ['meaning' => 'Over 250 dollars.'])->assertOk()->assertJsonPath('data.meaning', 'Over 250 dollars.')->assertJsonPath('data.term', 'Big order');
    $this->deleteJson(API.'/definitions/'.$id)->assertNoContent();

    expect(DefinitionModel::query()->count())->toBe(0);
});

it('manages verified queries and table notes', function (): void {
    $this->actingAs(admin());

    $query = $this->postJson(API.'/sources/shop/verified-queries', ['question' => 'How many orders?', 'query' => 'SELECT COUNT(*) FROM orders'])->assertCreated()->json('data.id');

    $this->getJson(API.'/sources/shop/verified-queries')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(API.'/verified-queries/'.$query)->assertOk()->assertJsonPath('data.question', 'How many orders?');
    $this->patchJson(API.'/verified-queries/'.$query, ['query' => 'DROP TABLE orders'])->assertUnprocessable()->assertJsonValidationErrors(['query']);
    $this->patchJson(API.'/verified-queries/'.$query, ['question' => 'Orders?'])->assertOk()->assertJsonPath('data.question', 'Orders?');
    $this->deleteJson(API.'/verified-queries/'.$query)->assertNoContent();

    $note = $this->postJson(API.'/sources/shop/table-notes', ['table' => 'orders', 'note' => 'One row per line.'])->assertCreated()->assertJsonPath('data.table', 'orders')->json('data.id');

    $this->postJson(API.'/sources/shop/table-notes', ['table' => 'secrets', 'note' => 'x'])->assertUnprocessable()->assertJsonValidationErrors(['table']);
    $this->getJson(API.'/sources/shop/table-notes')->assertOk()->assertJsonCount(1, 'data');
    $this->patchJson(API.'/table-notes/'.$note, ['note' => 'Totals in cents.'])->assertOk()->assertJsonPath('data.note', 'Totals in cents.');
    $this->deleteJson(API.'/table-notes/'.$note)->assertNoContent();

    expect(VerifiedQueryModel::query()->count())->toBe(0)
        ->and(TableNoteModel::query()->count())->toBe(0);
});

it('lets members read knowledge and dashboards but not change them', function (): void {
    $permissions = FakePermissions::install();
    $definition = DefinitionModel::query()->create(['source' => 'shop', 'term' => 'Big', 'slug' => 'big', 'meaning' => 'Large.']);
    $dashboard = DashboardModel::query()->create(['source' => 'shop', 'name' => 'Sales']);

    $this->actingAs(member('Grace Hopper', $permissions));

    $this->getJson(API.'/sources/shop/definitions')->assertOk();
    $this->getJson(API.'/definitions/'.$definition->uuid)->assertOk();
    $this->postJson(API.'/sources/shop/definitions', ['term' => 'x', 'meaning' => 'x'])->assertForbidden();
    $this->patchJson(API.'/definitions/'.$definition->uuid, ['meaning' => 'x'])->assertForbidden();
    $this->deleteJson(API.'/definitions/'.$definition->uuid)->assertForbidden();
    $this->postJson(API.'/sources/shop/verified-queries', ['question' => 'x', 'query' => 'SELECT 1'])->assertForbidden();
    $this->postJson(API.'/sources/shop/table-notes', ['table' => 'orders', 'note' => 'x'])->assertForbidden();

    $this->getJson(API.'/dashboards')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(API.'/dashboards/'.$dashboard->uuid)->assertOk();
    $this->postJson(API.'/dashboards', ['source' => 'shop', 'name' => 'x'])->assertForbidden();
    $this->patchJson(API.'/dashboards/'.$dashboard->uuid, ['name' => 'x'])->assertForbidden();
    $this->deleteJson(API.'/dashboards/'.$dashboard->uuid)->assertForbidden();
    $this->postJson(API.'/dashboards/'.$dashboard->uuid.'/charts', ['chart' => '0193a5b0-0000-7000-8000-000000000000'])->assertForbidden();

    $this->actingAs(user('No Abilities'));

    $this->getJson(API.'/sources/shop/definitions')->assertForbidden();
    $this->getJson(API.'/dashboards')->assertForbidden();
});

it('manages dashboards and pins charts', function (): void {
    $admin = admin();
    $chart = answered($admin)->charts()->sole();
    $this->actingAs($admin);

    $id = $this->postJson(API.'/dashboards', ['source' => 'shop', 'name' => 'Sales'])->assertCreated()->assertJsonPath('data.name', 'Sales')->json('data.id');

    $this->postJson(API.'/dashboards', ['source' => 'warehouse', 'name' => 'x'])->assertUnprocessable()->assertJsonValidationErrors(['source']);
    $this->patchJson(API.'/dashboards/'.$id, ['name' => 'Revenue'])->assertOk()->assertJsonPath('data.name', 'Revenue');
    $this->postJson(API.'/dashboards/'.$id.'/charts', ['chart' => $chart->uuid])->assertOk()->assertJsonPath('data.charts.0.id', $chart->uuid);
    $this->postJson(API.'/dashboards/'.$id.'/charts', ['chart' => '0193a5b0-0000-7000-8000-000000000000'])->assertUnprocessable()->assertJsonValidationErrors(['chart']);
    $this->getJson(API.'/dashboards')->assertOk()->assertJsonPath('data.0.charts_count', 1);
    $this->getJson(API.'/dashboards/'.$id)->assertOk()->assertJsonCount(1, 'data.charts')->assertJsonPath('data.charts.0.title', 'Prices');

    // Pinned, so anyone who may view dashboards sees it, whoever asked.
    $this->actingAs(member('Grace Hopper'));
    $this->getJson(API.'/charts/'.$chart->uuid)->assertOk();

    $this->actingAs(admin('Second Admin'));
    $this->deleteJson(API.'/dashboards/'.$id.'/charts/'.$chart->uuid)->assertOk()->assertJsonCount(0, 'data.charts');
    $this->deleteJson(API.'/dashboards/'.$id)->assertNoContent();

    expect(DashboardModel::query()->count())->toBe(0)
        ->and(ChartModel::query()->count())->toBe(1);
});
