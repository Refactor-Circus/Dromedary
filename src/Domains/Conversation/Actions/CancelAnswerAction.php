<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Dromedary\Domains\Conversation\Enums\AnswerStatus;
use RefactorCircus\Dromedary\Domains\Conversation\Events\AnswerCancelledActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Events\AnswerCancellingActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Events\AnswerCancellingFailedActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Cancel an answer that has not settled; the analysis stops before its next step.
 */
final class CancelAnswerAction extends Action
{
    protected function handle(MessageModel $answer): MessageModel
    {
        AnswerCancellingActionEvent::dispatch($answer);

        try {
            $result = DB::transaction(fn (): MessageModel => $this->perform($answer));
        } catch (Throwable $exception) {
            AnswerCancellingFailedActionEvent::dispatch($exception, $answer);

            throw $exception;
        }

        AnswerCancelledActionEvent::dispatch($result);

        return $result;
    }

    private function perform(MessageModel $answer): MessageModel
    {
        // Read again under a lock: the job may have settled it meanwhile.
        $current = MessageModel::query()->whereKey($answer->getKey())->lockForUpdate()->firstOrFail();

        if (! $current->isAnswer() || $current->status === null || $current->status->settled()) {
            throw ValidationException::withMessages(['answer' => 'Only an answer that is pending or running can be cancelled.']);
        }

        $current->status = AnswerStatus::Cancelled;
        $current->save();

        return $current;
    }
}
