<?php

declare(strict_types=1);

use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Transport\FakeTransporter;
use RefactorCircus\Cortex\Domains\Tool\Services\ToolRegistry;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\DefinitionModel;
use RefactorCircus\Dromedary\Facades\Dromedary;
use RefactorCircus\Dromedary\Mcp\DromedaryServer;
use RefactorCircus\Keen\Facades\Keen;
use RefactorCircus\Keystone\Testing\FakePermissions;

it('declares no history tool of its own, and gets Keen\'s while it audits', function (): void {
    $names = array_map(fn (string $tool): string => app($tool)->name(), DromedaryServer::TOOLS);

    expect($names)->not->toContain('list-dromedary-history-tool')
        ->and(dromedaryHistoryTool()?->name())->toBe('list-dromedary-history-tool')
        ->and(Keen::audits('dromedary'))->toBeTrue();
});

it('offers the history tool only while dromedary.keen.history.mcp is the boolean true', function (mixed $flag): void {
    config()->set('dromedary.keen.history.mcp', $flag);

    expect(dromedaryHistoryTool())->toBeNull();
})->with([false, 'true', 1, null]);

it('adds the history tool once however often the context is built', function (): void {
    $server = new DromedaryServer(new FakeTransporter);
    $server->createContext();

    $found = $server->createContext()->tools()
        ->filter(fn (mixed $tool): bool => $tool instanceof Tool && $tool->name() === 'list-dromedary-history-tool');

    expect($found)->toHaveCount(1);
});

it('decides who reads its history, refusing a guest', function (): void {
    expect(Keen::decidesHistory('dromedary'))->toBeTrue()
        ->and(Keen::allowsHistory('dromedary', null))->toBeFalse();

    $this->getJson(route('dromedary.history.index'))->assertUnauthorized();
});

it('serves the whole history only with dromedary.audit.view', function (): void {
    $permissions = FakePermissions::install();
    $member = member('Grace Hopper', $permissions);

    $this->actingAs($member)->getJson(route('dromedary.history.index'))->assertForbidden();

    $permissions->grant($member, 'dromedary.audit.view');

    $this->actingAs($member)->getJson(route('dromedary.history.index'))->assertOk();
});

it('lets every signed-in user read the history while authorization is off', function (): void {
    config()->set('dromedary.authorization.enabled', false);

    $this->actingAs(user())->getJson(route('dromedary.history.index'))->assertOk();
});

it('records what people do, and not the analyst\'s own bookkeeping', function (): void {
    $admin = admin();

    Dromedary::fake('Three products.');
    Dromedary::ask('shop', 'How many products are there?', $admin);

    $this->actingAs($admin);
    $this->postJson(route('dromedary.definitions.store', ['source' => 'shop']), ['term' => 'Big order', 'meaning' => 'Over 250.'])->assertCreated();

    $actions = array_column($this->getJson(route('dromedary.history.index'))->assertOk()->json('data'), 'action');

    expect($actions)->not->toBe([])
        ->and(DefinitionModel::query()->count())->toBe(1)
        ->and(array_filter($actions, fn (string $action): bool => str_contains($action, 'step') || str_contains($action, 'settl') || str_contains($action, 'stor')))->toBe([]);
});

it('serves no history and offers no history tool with auditing off', function (): void {
    config()->set('dromedary.audit.enabled', false);

    expect(Keen::audits('dromedary'))->toBeFalse()
        ->and(dromedaryHistoryTool())->toBeNull();

    $this->actingAs(admin())->getJson(route('dromedary.history.index'))->assertNotFound();
});

it('is pulled by cortex, each tool under the package\'s name', function (): void {
    $tools = app(ToolRegistry::class);

    foreach (DromedaryServer::TOOLS as $class) {
        $name = 'dromedary__'.app($class)->name();

        expect($tools->has($name))->toBeTrue($name.' is not in Cortex\'s registry.')
            ->and(strlen($name))->toBeLessThanOrEqual(64);
    }

    // Cortex 4 reads the tools DromedaryServer::createContext() serves, so the
    // history tool Dromedary opts in to reaches agents too.
    expect($tools->has('dromedary__list-dromedary-history-tool'))->toBeTrue()
        ->and($tools->tagsFor('dromedary__ask-question-tool'))->toBe(['dromedary']);
});
