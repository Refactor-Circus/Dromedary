<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Actions;

use RefactorCircus\Dromedary\Domains\Conversation\Events\ConversationShowingActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Events\ConversationShowingFailedActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Events\ConversationShownActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Models\ConversationModel;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * A conversation with its questions and answers, each answer with its steps and charts.
 */
final class ShowConversationAction extends Action
{
    protected function handle(ConversationModel $conversation): ConversationModel
    {
        ConversationShowingActionEvent::dispatch($conversation);

        try {
            $result = $this->perform($conversation);
        } catch (Throwable $exception) {
            ConversationShowingFailedActionEvent::dispatch($exception, $conversation);

            throw $exception;
        }

        ConversationShownActionEvent::dispatch($conversation);

        return $result;
    }

    private function perform(ConversationModel $conversation): ConversationModel
    {
        return $conversation->loadMissing(['messages.steps', 'messages.charts']);
    }
}
