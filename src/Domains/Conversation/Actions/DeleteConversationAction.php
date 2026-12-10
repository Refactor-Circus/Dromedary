<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Actions;

use Illuminate\Support\Facades\DB;
use RefactorCircus\Dromedary\Domains\Conversation\Events\ConversationDeletedActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Events\ConversationDeletingActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Models\ConversationModel;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;
use RefactorCircus\Dromedary\Domains\Conversation\Models\StepModel;
use RefactorCircus\Dromedary\Domains\Dashboard\Actions\DeleteUnpinnedChartsAction;
use RefactorCircus\Keystone\Actions\Action;

/**
 * Delete a conversation with its messages, steps and the charts nobody pinned.
 */
final class DeleteConversationAction extends Action
{
    public function __construct(
        private readonly DeleteUnpinnedChartsAction $charts,
    ) {}

    protected function handle(ConversationModel $conversation): void
    {
        ConversationDeletingActionEvent::dispatch($conversation);

        DB::transaction(function () use ($conversation): void {
            $this->perform($conversation);
        });

        ConversationDeletedActionEvent::dispatch($conversation);
    }

    private function perform(ConversationModel $conversation): void
    {
        /** @var list<int> $messages */
        $messages = MessageModel::query()->where('conversation_id', $conversation->id)->pluck('id')->all();

        $this->charts->execute($messages);

        // Explicitly, not by the foreign keys' cascade: SQLite only enforces
        // those when the connection asks it to.
        StepModel::query()->whereIn('message_id', $messages)->delete();
        MessageModel::query()->where('conversation_id', $conversation->id)->delete();

        $conversation->delete();
    }
}
