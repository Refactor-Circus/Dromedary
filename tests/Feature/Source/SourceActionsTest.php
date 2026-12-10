<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use RefactorCircus\Dromedary\Domains\Source\Actions\ListSourcesAction;
use RefactorCircus\Dromedary\Domains\Source\Actions\ShowSourceAction;
use RefactorCircus\Dromedary\Domains\Source\Events\SourceShownActionEvent;
use RefactorCircus\Dromedary\Domains\Source\Events\SourcesListedActionEvent;
use RefactorCircus\Dromedary\Domains\Source\Services\SourceRegistry;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;
use RefactorCircus\Keystone\Testing\FakePermissions;

it('lists the sources the viewer may query', function (): void {
    $permissions = FakePermissions::install();
    $member = member(permissions: $permissions);
    $stranger = user('Nobody Special');

    expect(array_map(fn ($source) => $source->key, app(ListSourcesAction::class)->execute($member)))->toBe(['shop'])
        ->and(app(ListSourcesAction::class)->execute($stranger))->toBe([])
        ->and(app(ListSourcesAction::class)->execute(null))->toBe([]);
});

it('lets a gate ability deny one source', function (): void {
    $member = member();

    Gate::define('dromedary.sources.query:shop', fn (): bool => false);

    expect(app(ListSourcesAction::class)->execute($member))->toBe([]);
});

it('lists every source with authorization off', function (): void {
    config()->set('dromedary.authorization.enabled', false);

    expect(app(ListSourcesAction::class)->execute(null))->toHaveCount(1);
});

it('shows a source with its query language and offered tables', function (): void {
    $shown = app(ShowSourceAction::class)->execute(app(SourceRegistry::class)->find('shop'));

    expect($shown->language)->toBe('SQLite')
        ->and(array_map(fn ($table) => $table->name, $shown->tables))->toEqualCanonicalizing(['customers', 'orders', 'products']);
});

it('announces reads as read events', function (): void {
    Event::fake([SourcesListedActionEvent::class, SourceShownActionEvent::class]);

    app(ListSourcesAction::class)->execute(null);
    app(ShowSourceAction::class)->execute(app(SourceRegistry::class)->find('shop'));

    Event::assertDispatched(SourcesListedActionEvent::class, fn ($event) => $event instanceof ReadActionEvent);
    Event::assertDispatched(SourceShownActionEvent::class, fn ($event) => $event instanceof ReadActionEvent);
});
