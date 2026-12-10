<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Actions;

use RefactorCircus\Dromedary\Domains\Conversation\Events\ConversationShowingActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Events\ConversationShownActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Models\ConversationModel;
use RefactorCircus\Keystone\Actions\Action;

/**
 * A conversation with its questions and answers, each answer with its steps and charts.
 */
final class ShowConversationAction extends Action
{
    protected function handle(ConversationModel $conversation): ConversationModel
    {
        ConversationShowingActionEvent::dispatch($conversation);

        $result = $this->perform($conversation);

        ConversationShownActionEvent::dispatch($conversation);

        return $result;
    }

    private function perform(ConversationModel $conversation): ConversationModel
    {
        return $conversation->loadMissing(['messages.steps', 'messages.charts']);
    }
}
