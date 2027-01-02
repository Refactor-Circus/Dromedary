<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Actions;

use RefactorCircus\Dromedary\Domains\Conversation\Events\AnswerShowingActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Events\AnswerShowingFailedActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Events\AnswerShownActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * An answer with the steps the analyst took and the charts it rendered.
 */
final class ShowAnswerAction extends Action
{
    protected function handle(MessageModel $answer): MessageModel
    {
        AnswerShowingActionEvent::dispatch($answer);

        try {
            $result = $this->perform($answer);
        } catch (Throwable $exception) {
            AnswerShowingFailedActionEvent::dispatch($exception, $answer);

            throw $exception;
        }

        AnswerShownActionEvent::dispatch($answer);

        return $result;
    }

    private function perform(MessageModel $answer): MessageModel
    {
        return $answer->loadMissing(['conversation', 'steps', 'charts']);
    }
}
