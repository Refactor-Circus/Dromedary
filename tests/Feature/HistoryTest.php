<?php

declare(strict_types=1);

use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Transport\FakeTransporter;
use RefactorCircus\Cortex\Domains\Tool\Services\ToolRegistry;
use RefactorCircus\Dromedary\Domains\Dashboard\Actions\CreateDashboardAction;
use RefactorCircus\Dromedary\Domains\Dashboard\Data\CreateDashboardData;
use RefactorCircus\Dromedary\Facades\Dromedary;
use RefactorCircus\Dromedary\Mcp\DromedaryServer;
use RefactorCircus\Keen\Facades\Keen;
use RefactorCircus\Keystone\Testing\FakePermissions;

/**
 * The history tool Keen adds to Dromedary's server, as a fresh context
 * offers it, or null while it is not offered.
 */
function dromedaryHistoryTool(): ?Tool
{
    $tool = (new DromedaryServer(new FakeTransporter))->createContext()->tools()
        ->first(fn (mixed $tool): bool => $tool instanceof Tool && $tool->name() === 'list-dromedary-history-tool');

    return $tool instanceof Tool ? $tool : null;
}

it('declares no history tool of its own, and gets Keen\'s while it audits', function (): void {
    $names = array_map(fn (string $tool): string => app($tool)->name(), DromedaryServer::TOOLS);

    expect($names)->not->toContain('list-dromedary-history-tool')
        ->and(dromedaryHistoryTool()?->name())->toBe('list-dromedary-history-tool')
        ->and(Keen::audits('dromedary'))->toBeTrue();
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
    app(CreateDashboardAction::class)->execute(new CreateDashboardData('shop', 'Sales'));

    $actions = array_column($this->getJson(route('dromedary.history.index'))->assertOk()->json('data'), 'action');

    expect($actions)->not->toBe([])
        ->and(array_filter($actions, fn (string $action): bool => str_contains($action, 'step') || str_contains($action, 'settl') || str_contains($action, 'chart')))->toBe([]);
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

    expect($tools->has('dromedary__list-dromedary-history-tool'))->toBeTrue()
        ->and($tools->tagsFor('dromedary__ask-question-tool'))->toBe(['dromedary']);
});
