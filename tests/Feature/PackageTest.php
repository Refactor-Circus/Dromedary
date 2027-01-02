<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Laravel\Mcp\Server\Registrar;
use RefactorCircus\Dromedary\Domains\Chart\Models\ChartModel;
use RefactorCircus\Dromedary\Domains\Conversation\Enums\AnswerStatus;
use RefactorCircus\Dromedary\Domains\Conversation\Enums\MessageRole;
use RefactorCircus\Dromedary\Domains\Conversation\Models\ConversationModel;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;
use RefactorCircus\Dromedary\Domains\Conversation\Models\StepModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\DefinitionModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\TableNoteModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\VerifiedQueryModel;
use RefactorCircus\Dromedary\DromedaryServiceProvider;
use RefactorCircus\Dromedary\Facades\Dromedary;
use RefactorCircus\Dromedary\Support\Authorization\DromedaryAbilities;
use RefactorCircus\Dromedary\Support\Tables;
use RefactorCircus\Dromedary\Tests\Concerns\PublishesIntoScratchPaths;
use RefactorCircus\Keystone\Authorization\Abilities;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;
use RefactorCircus\Keystone\Packages\PackageRegistry;
use RefactorCircus\Keystone\Testing\Arch;
use RefactorCircus\Keystone\Testing\ConfigShape;

// vendor:publish writes into the host's database/ and config/: a scratch
// copy of each, never Testbench's skeleton, whose migrations the suite's
// other parallel workers run.
uses(RebootsWithConfig::class, PublishesIntoScratchPaths::class);

/**
 * One saved record of every Dromedary model.
 *
 * @return array<class-string, Model>
 */
function oneOfEach(): array
{
    $conversation = ConversationModel::query()->create(['source' => 'shop', 'title' => 'Title']);
    $message = MessageModel::query()->create(['conversation_id' => $conversation->id, 'role' => MessageRole::Assistant, 'status' => AnswerStatus::Pending]);

    return [
        ConversationModel::class => $conversation,
        MessageModel::class => $message,
        StepModel::class => StepModel::query()->create(['message_id' => $message->id, 'position' => 1, 'tool' => 'run-query']),
        DefinitionModel::class => DefinitionModel::query()->create(['source' => 'shop', 'term' => 'Term', 'slug' => 'term', 'meaning' => 'Meaning.']),
        VerifiedQueryModel::class => VerifiedQueryModel::query()->create(['source' => 'shop', 'question' => 'Q?', 'query' => 'SELECT 1']),
        TableNoteModel::class => TableNoteModel::query()->create(['source' => 'shop', 'table_name' => 'orders', 'note' => 'Note.']),
        ChartModel::class => ChartModel::query()->create(['source' => 'shop', 'title' => 'Chart', 'spec' => ['mark' => 'bar'], 'query' => 'SELECT 1']),
    ];
}

it('registers with keystone as dromedary', function (): void {
    $package = app(PackageRegistry::class)->get('dromedary');

    expect($package->label)->toBe('Dromedary')
        ->and($package->authorizes())->toBeTrue()
        ->and(Dromedary::sources()->has('shop'))->toBeTrue();
});

it('follows the suite config pattern', function (): void {
    ConfigShape::assertFollowsSuitePattern('dromedary', dirname(__DIR__, 2).'/config/dromedary.php');
});

it('ships safe defaults', function (): void {
    $config = require dirname(__DIR__, 2).'/config/dromedary.php';

    expect(array_keys($config))->toBe(['sources', 'limits', 'queue', 'charts', 'retention_days', 'tables', 'routes', 'mcp', 'authorization', 'abilities', 'policies', 'audit', 'keen', 'spotlight', 'cortex'])
        ->and($config['sources'])->toBe([])
        ->and($config['limits'])->toBe([
            'timeout_ms' => 15000, 'max_rows' => 5000, 'model_rows' => 50, 'model_bytes' => 16384,
            'max_steps' => 15, 'deadline_seconds' => 180, 'asks_per_minute' => 10, 'knowledge_bytes' => 8192,
        ])
        ->and($config['queue']['sync'])->toBeFalse()
        ->and($config['charts'])->toBe(['ttl' => 300])
        ->and($config['retention_days'])->toBeNull()
        ->and($config['tables'])->toBe(Tables::DEFAULTS)
        ->and($config['routes']['middleware'])->toBe(['api', 'auth:api'])
        ->and($config['abilities'])->toBe(DromedaryAbilities::KEYS)
        ->and($config['keen'])->toBe(['history' => ['routes' => true, 'mcp' => true]])
        ->and($config['cortex'])->toBe(['enabled' => true, 'server' => 'dromedary', 'tools' => null]);
});

it('registers its history route in its own API group, and none with dromedary.keen.history.routes off', function (): void {
    $history = app('router')->getRoutes()->getByName('dromedary.history.index');

    expect($history?->uri())->toBe('api/dromedary/history')
        ->and($history?->gatherMiddleware())->toBe(app('router')->getRoutes()->getByName('dromedary.sources.index')?->gatherMiddleware());

    $this->rebootWith(['dromedary.keen.history.routes' => false, 'dromedary.keen.history.mcp' => false]);

    expect(app('router')->getRoutes()->getByName('dromedary.history.index'))->toBeNull()
        ->and(app('router')->getRoutes()->getByName('dromedary.sources.index'))->not->toBeNull()
        ->and(dromedaryHistoryTool())->toBeNull();
});

it('turns the routes and web mcp off by their switches', function (): void {
    $this->rebootWith(['dromedary.routes.enabled' => false, 'dromedary.mcp.web.enabled' => false]);

    expect(app('router')->getRoutes()->getByName('dromedary.sources.index'))->toBeNull()
        ->and(app(Registrar::class)->getWebServer('mcp/dromedary'))->toBeNull();
});

it('creates every table, and a model for each but the pivot', function (): void {
    foreach (Tables::DEFAULTS as $key => $table) {
        expect(Schema::hasTable($table))->toBeTrue($table.' was not created.')
            ->and(Tables::name($key))->toBe($table);
    }

    foreach (oneOfEach() as $class => $model) {
        expect(Tables::DEFAULTS)->toContain($model->getTable())
            ->and($model->exists)->toBeTrue($class.' was not saved.');
    }
});

it('never loads its migration into the host migrator', function (): void {
    $registered = array_map(fn (string $path): string => (string) (realpath($path) ?: $path), app('migrator')->paths());

    expect($registered)->not->toContain(realpath(dirname(__DIR__, 2).'/database/migrations'));
});

it('publishes its migration under the dromedary and dromedary-migrations tags', function (): void {
    $source = (string) realpath(dirname(__DIR__, 2).'/database/migrations');

    foreach (['dromedary', 'dromedary-migrations'] as $tag) {
        $paths = collect(ServiceProvider::pathsToPublish(DromedaryServiceProvider::class, $tag))
            ->mapWithKeys(fn (string $to, string $from): array => [(string) realpath($from) => $to]);

        expect($paths->get($source))->toBe(database_path('migrations'), $tag.' does not publish the migration.');
    }
});

it('copies its migration into the host with dromedary-migrations', function (): void {
    $before = array_map(fn (SplFileInfo $file): string => $file->getPathname(), File::files(database_path('migrations')));
    $published = [];

    try {
        $this->artisan('vendor:publish', ['--tag' => 'dromedary-migrations'])->assertSuccessful();

        $published = array_values(array_diff(
            array_map(fn (SplFileInfo $file): string => $file->getPathname(), File::files(database_path('migrations'))),
            $before,
        ));

        expect($published)->toHaveCount(1)
            ->and(basename($published[0]))->toEndWith('_create_dromedary_tables.php');
    } finally {
        File::delete($published);
    }
});

it('names its tables from config', function (): void {
    $renamed = array_map(fn (string $table): string => 'analyst_'.substr($table, strlen('dromedary_')), Tables::DEFAULTS);

    $this->rebootWith(['dromedary.tables' => $renamed]);

    foreach ($renamed as $table) {
        expect(Schema::hasTable($table))->toBeTrue($table.' was not created.');
    }

    expect(Schema::hasTable('dromedary_conversations'))->toBeFalse();

    Dromedary::fake('Renamed.');

    $answer = Dromedary::ask('shop', 'Renamed?', admin());

    expect($answer->getTable())->toBe('analyst_messages')
        ->and($answer->refresh()->content)->toBe('Renamed.');

    foreach (oneOfEach() as $model) {
        expect($model->getTable())->toStartWith('analyst_');
    }
});

it('gives every record a uuid it is addressed by', function (): void {
    foreach (oneOfEach() as $class => $model) {
        if ($class === StepModel::class) {
            continue;
        }

        expect($model->getRouteKeyName())->toBe('uuid')
            ->and($model->getAttribute('uuid'))->toBeString()->toHaveLength(36);
    }
});

it('fires a lifecycle event for every hook of every model', function (): void {
    $events = [];

    Event::listen(ModelLifecycleEvent::class, function (ModelLifecycleEvent $event) use (&$events): void {
        $events[$event->model()::class][$event->hook()] = true;
    });

    $models = oneOfEach();

    foreach ($models as $class => $model) {
        $model->setAttribute('created_at', now()->addMinute());
        $model->save();
        $model->replicate();
        $class::query()->find($model->getKey());
    }

    foreach (array_reverse($models) as $model) {
        $model->delete();
    }

    foreach ([ConversationModel::class, MessageModel::class, StepModel::class, DefinitionModel::class, VerifiedQueryModel::class, TableNoteModel::class, ChartModel::class] as $class) {
        expect(array_keys($events[$class] ?? []))->toEqualCanonicalizing(Arch::MODEL_HOOKS, $class.' misses a lifecycle event.');
    }
});

it('declares its abilities, all for admin and three for member', function (): void {
    $abilities = app(Abilities::class);

    foreach (array_keys(DromedaryAbilities::ABILITIES) as $ability) {
        expect($abilities->has($ability))->toBeTrue($ability.' is not declared.')
            ->and(DromedaryAbilities::grantTo($ability))->toContain('admin');
    }

    expect(array_values(array_filter(array_keys(DromedaryAbilities::ABILITIES), fn (string $ability): bool => in_array('member', DromedaryAbilities::grantTo($ability), true))))
        ->toBe(['dromedary.sources.query', 'dromedary.knowledge.view'])
        ->and(DromedaryAbilities::grantTo('dromedary.nope'))->toBe([]);
});

it('reads ability names from config', function (): void {
    config()->set('dromedary.abilities.query', 'analytics.ask');

    expect(DromedaryAbilities::name('query'))->toBe('analytics.ask')
        ->and(DromedaryAbilities::name('view_knowledge'))->toBe('dromedary.knowledge.view');
});

it('registers a policy for every model, and lets the host swap one', function (): void {
    foreach (config('dromedary.policies') as $model => $policy) {
        expect(Gate::getPolicyFor($model))->toBeInstanceOf($policy);
    }
});

it('lets everyone signed in through with authorization off', function (): void {
    config()->set('dromedary.authorization.enabled', false);
    Dromedary::fake();

    $this->actingAs(user('No Abilities'));

    $this->getJson('/api/dromedary/sources')->assertOk()->assertJsonCount(1, 'data');
    $this->postJson('/api/dromedary/conversations', ['source' => 'shop', 'question' => 'Open?'])->assertStatus(202);
    $this->getJson('/api/dromedary/charts')->assertOk();
});

it('still authenticates with authorization off', function (): void {
    config()->set('dromedary.authorization.enabled', false);

    $this->getJson('/api/dromedary/sources')->assertUnauthorized();
});
