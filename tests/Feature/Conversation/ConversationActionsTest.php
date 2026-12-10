<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Laravel\Ai\Responses\Data\ToolCall;
use RefactorCircus\Dromedary\Domains\Analysis\Agents\AnalystAgent;
use RefactorCircus\Dromedary\Domains\Analysis\Contracts\Analyst;
use RefactorCircus\Dromedary\Domains\Analysis\Jobs\RunAnalysisJob;
use RefactorCircus\Dromedary\Domains\Conversation\Actions\AskQuestionAction;
use RefactorCircus\Dromedary\Domains\Conversation\Actions\CancelAnswerAction;
use RefactorCircus\Dromedary\Domains\Conversation\Actions\DeleteConversationAction;
use RefactorCircus\Dromedary\Domains\Conversation\Actions\ListConversationsAction;
use RefactorCircus\Dromedary\Domains\Conversation\Actions\ShowAnswerAction;
use RefactorCircus\Dromedary\Domains\Conversation\Actions\ShowConversationAction;
use RefactorCircus\Dromedary\Domains\Conversation\Actions\VerifyAnswerAction;
use RefactorCircus\Dromedary\Domains\Conversation\Data\AskQuestionData;
use RefactorCircus\Dromedary\Domains\Conversation\Data\ListConversationsData;
use RefactorCircus\Dromedary\Domains\Conversation\Enums\AnswerStatus;
use RefactorCircus\Dromedary\Domains\Conversation\Enums\MessageRole;
use RefactorCircus\Dromedary\Domains\Conversation\Events\AnswerSettledActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Events\QuestionAskedActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Events\QuestionAskingActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Events\StepRecordedActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Models\ConversationModel;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;
use RefactorCircus\Dromedary\Domains\Conversation\Models\StepModel;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\ChartModel;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\DashboardModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\VerifiedQueryModel;
use RefactorCircus\Dromedary\Facades\Dromedary;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;
use RefactorCircus\Keystone\Contracts\UnauditedActionEvent;
use RefactorCircus\Keystone\Testing\FakePermissions;

function ask(string $question, ?Authenticatable $user, ?string $conversation = null, string $source = 'shop'): MessageModel
{
    return app(AskQuestionAction::class)->execute(new AskQuestionData($source, $question, $conversation), $user);
}

it('stores the question and a pending answer in a new conversation, and queues the analysis', function (): void {
    config()->set('dromedary.queue.sync', false);
    config()->set('dromedary.queue.connection', 'redis');
    config()->set('dromedary.queue.name', 'analysis');
    Queue::fake();

    $admin = admin();
    $answer = ask("Which product line\n grew fastest last quarter?", $admin);
    $conversation = $answer->conversation;

    expect($answer->role)->toBe(MessageRole::Assistant)
        ->and($answer->status)->toBe(AnswerStatus::Pending)
        ->and($answer->content)->toBeNull()
        ->and($conversation->source)->toBe('shop')
        ->and($conversation->title)->toBe('Which product line grew fastest last quarter?')
        ->and($conversation->ownedBy($admin))->toBeTrue()
        ->and($conversation->messages->pluck('role')->all())->toBe([MessageRole::User, MessageRole::Assistant])
        ->and($answer->question()?->content)->toBe("Which product line\n grew fastest last quarter?");

    Queue::assertPushed(RunAnalysisJob::class, fn (RunAnalysisJob $job): bool => $job->answerId === $answer->id
        && $job->connection === 'redis' && $job->queue === 'analysis' && $job->tries === 1);
});

it('does not start the analysis when asking rolls back', function (): void {
    Queue::fake();
    config()->set('dromedary.queue.sync', false);
    $admin = admin();

    try {
        DB::transaction(function () use ($admin): void {
            ask('Rolled back?', $admin);

            throw new RuntimeException('roll back');
        });
    } catch (RuntimeException) {
        //
    }

    expect(MessageModel::query()->count())->toBe(0);
    Queue::assertNothingPushed();
});

it('limits the title to 80 characters', function (): void {
    Dromedary::fake();

    expect(mb_strlen(ask(str_repeat('long question ', 20), admin())->conversation->title))->toBeLessThanOrEqual(80);
});

it('continues a conversation of the same person and source', function (): void {
    Dromedary::fake();
    $admin = admin();

    $first = ask('First?', $admin);
    $second = ask('Second?', $admin, $first->conversation->uuid);

    expect($second->conversation_id)->toBe($first->conversation_id)
        ->and(ConversationModel::query()->count())->toBe(1)
        ->and($second->conversation->messages)->toHaveCount(4);
});

it('refuses with a field-keyed error', function (Closure $attempt, string $field): void {
    Dromedary::fake();

    try {
        $attempt();
        $this->fail('Asking should have been refused.');
    } catch (ValidationException $exception) {
        expect(array_keys($exception->errors()))->toBe([$field]);
    }

    expect(MessageModel::query()->where('content', 'Refused?')->count())->toBe(0);
})->with([
    'an unknown source' => [fn () => ask('Refused?', admin(), source: 'warehouse'), 'source'],
    'a source the person may not query' => [fn () => ask('Refused?', user('No Abilities')), 'source'],
    'a guest' => [fn () => ask('Refused?', null), 'source'],
    'someone else\'s conversation' => [function (): void {
        $permissions = FakePermissions::install();
        $theirs = ask('Theirs', member('Grace Hopper', $permissions));

        ask('Refused?', member('Alan Turing', $permissions), $theirs->conversation->uuid);
    }, 'conversation'],
    'a conversation that does not exist' => [fn () => ask('Refused?', admin(), '0193a5b0-0000-7000-8000-000000000000'), 'conversation'],
    'a conversation about another source' => [function (): void {
        config()->set('dromedary.sources.other', ['connection' => 'shop']);
        $admin = admin();

        ask('Refused?', $admin, ask('Mine', $admin)->conversation->uuid, 'other');
    }, 'conversation'],
]);

it('validates input from code as the api does', function (): void {
    Dromedary::ask('shop', str_repeat('x', 4001), admin());
})->throws(ValidationException::class);

it('announces asking, and keeps steps and settling out of the audit log', function (): void {
    AnalystAgent::fake([new ToolCall('c1', 'list-tables', []), 'Done.']);
    Event::fake([QuestionAskingActionEvent::class, StepRecordedActionEvent::class, AnswerSettledActionEvent::class]);

    $answer = ask('Audited?', admin());
    app(Analyst::class)->answer($answer);

    Event::assertDispatched(QuestionAskingActionEvent::class);
    Event::assertDispatched(StepRecordedActionEvent::class, fn ($event) => $event instanceof UnauditedActionEvent);
    Event::assertDispatched(AnswerSettledActionEvent::class, fn ($event) => $event instanceof UnauditedActionEvent);

    expect(is_subclass_of(QuestionAskedActionEvent::class, ActionFinishedEvent::class))->toBeTrue()
        ->and(is_subclass_of(QuestionAskedActionEvent::class, UnauditedActionEvent::class))->toBeFalse();
});

it('cancels a pending answer, and only once', function (): void {
    config()->set('dromedary.queue.sync', false);
    Queue::fake();

    $answer = ask('Cancel?', admin());
    $cancelled = app(CancelAnswerAction::class)->execute($answer);

    expect($cancelled->status)->toBe(AnswerStatus::Cancelled);

    expect(fn () => app(CancelAnswerAction::class)->execute($cancelled))->toThrow(ValidationException::class);
});

it('refuses to cancel what has settled or is not an answer', function (): void {
    Dromedary::fake();
    $answer = ask('Done?', admin())->refresh();

    foreach ([$answer, $answer->question()] as $message) {
        try {
            app(CancelAnswerAction::class)->execute($message);
            $this->fail('Cancelling should have been refused.');
        } catch (ValidationException $exception) {
            expect(array_keys($exception->errors()))->toBe(['answer']);
        }
    }
});

it('marks an answer correct as a verified query, once', function (): void {
    AnalystAgent::fake([
        new ToolCall('c1', 'run-query', ['query' => 'SELECT nope FROM products']),
        new ToolCall('c2', 'run-query', ['query' => 'SELECT COUNT(*) AS n FROM products']),
        'Three.',
    ]);

    $answer = ask('How many products?', admin())->refresh();
    $query = app(VerifyAnswerAction::class)->execute($answer);

    expect($query)->toBeInstanceOf(VerifiedQueryModel::class)
        ->and($query->source)->toBe('shop')
        ->and($query->question)->toBe('How many products?')
        ->and($query->query)->toBe('SELECT COUNT(*) AS n FROM products')
        ->and($answer->refresh()->verified_at)->not->toBeNull();

    expect(fn () => app(VerifyAnswerAction::class)->execute($answer))->toThrow(ValidationException::class, 'already marked correct');
});

it('refuses to verify an answer with no successful query, or one that is not answered', function (): void {
    Dromedary::fake('No SQL was run.');
    $answered = ask('Nothing to keep?', admin())->refresh();

    expect(fn () => app(VerifyAnswerAction::class)->execute($answered))->toThrow(ValidationException::class, 'ran no successful query');

    config()->set('dromedary.queue.sync', false);
    Queue::fake();
    $pending = ask('Pending?', admin('Grace Hopper'));

    expect(fn () => app(VerifyAnswerAction::class)->execute($pending))->toThrow(ValidationException::class, 'Only an answered question');
    expect(VerifiedQueryModel::query()->count())->toBe(0);
});

it('lists only the owner\'s conversations, most recently active first', function (): void {
    Dromedary::fake();
    $permissions = FakePermissions::install();
    $grace = member('Grace Hopper', $permissions);
    $alan = member('Alan Turing', $permissions);

    $this->travelTo('2026-03-01 10:00:00');
    $older = ask('Older', $grace)->conversation;
    $this->travelTo('2026-03-02 10:00:00');
    $newer = ask('Newer', $grace)->conversation;
    ask('Not mine', $alan);
    $this->travelTo('2026-03-03 10:00:00');
    ask('Bump', $grace, $older->uuid);

    $mine = app(ListConversationsAction::class)->execute(new ListConversationsData, $grace);
    $all = app(ListConversationsAction::class)->execute(new ListConversationsData(perPage: 2));

    expect(collect($mine->items())->pluck('id')->all())->toBe([$older->id, $newer->id])
        ->and($all->items())->toHaveCount(2)
        ->and($all->hasMorePages())->toBeTrue()
        ->and(app(ListConversationsAction::class)->execute(new ListConversationsData(source: 'other'))->items())->toBe([]);
});

it('shows a conversation and an answer with their steps and charts loaded', function (): void {
    AnalystAgent::fake([new ToolCall('c1', 'list-tables', []), 'Done.']);
    $answer = ask('Show?', admin())->refresh();

    $conversation = app(ShowConversationAction::class)->execute($answer->conversation->fresh());
    $shown = app(ShowAnswerAction::class)->execute($answer->fresh());

    expect($conversation->relationLoaded('messages'))->toBeTrue()
        ->and($conversation->messages[1]->relationLoaded('steps'))->toBeTrue()
        ->and($conversation->messages[1]->relationLoaded('charts'))->toBeTrue()
        ->and($shown->steps)->toHaveCount(1)
        ->and($shown->relationLoaded('charts'))->toBeTrue();
});

it('deletes a conversation with its messages, steps and unpinned charts, and keeps pinned charts', function (): void {
    $spec = json_encode(['mark' => 'bar', 'encoding' => ['x' => ['field' => 'line']]]);

    AnalystAgent::fake([
        new ToolCall('c1', 'render-chart', ['title' => 'Pinned', 'query' => 'SELECT line FROM products', 'spec' => $spec]),
        new ToolCall('c2', 'render-chart', ['title' => 'Loose', 'query' => 'SELECT line FROM products', 'spec' => $spec]),
        'Two charts.',
    ]);

    $answer = ask('Charts?', admin())->refresh();
    $pinned = ChartModel::query()->where('title', 'Pinned')->sole();

    $dashboard = DashboardModel::query()->create(['source' => 'shop', 'name' => 'Board']);
    $dashboard->charts()->attach($pinned->id, ['position' => 1]);

    app(DeleteConversationAction::class)->execute($answer->conversation);

    expect(ConversationModel::query()->count())->toBe(0)
        ->and(MessageModel::query()->count())->toBe(0)
        ->and(StepModel::query()->count())->toBe(0)
        ->and(ChartModel::query()->pluck('title')->all())->toBe(['Pinned'])
        ->and($pinned->refresh()->message_id)->toBeNull()
        ->and($dashboard->charts()->count())->toBe(1);
});

it('prunes conversations older than the retention, and nothing without one', function (): void {
    Dromedary::fake();
    $admin = admin();

    $this->travelTo('2026-01-01 00:00:00');
    ask('Old', $admin);
    $this->travelTo('2026-03-01 00:00:00');
    ask('Recent', $admin);

    $this->artisan('dromedary:prune')->assertSuccessful();
    expect(ConversationModel::query()->count())->toBe(2);

    config()->set('dromedary.retention_days', 30);

    $this->artisan('dromedary:prune')->assertSuccessful();
    expect(ConversationModel::query()->pluck('title')->all())->toBe(['Recent']);
});
