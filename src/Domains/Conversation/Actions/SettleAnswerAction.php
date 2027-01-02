<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Actions;

use Illuminate\Support\Facades\DB;
use RefactorCircus\Dromedary\Domains\Conversation\Enums\AnswerStatus;
use RefactorCircus\Dromedary\Domains\Conversation\Events\AnswerSettledActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Events\AnswerSettlingActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Events\AnswerSettlingFailedActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Move an answer on: to running when its analysis starts, then to answered, failed or cancelled. A settled answer never changes again.
 */
final class SettleAnswerAction extends Action
{
    /**
     * @param  array<string, int>|null  $usage
     */
    protected function handle(MessageModel $answer, AnswerStatus $status, ?string $content = null, ?string $failure = null, ?array $usage = null): MessageModel
    {
        AnswerSettlingActionEvent::dispatch($answer, $status);

        try {
            $result = DB::transaction(fn (): MessageModel => $this->perform($answer, $status, $content, $failure, $usage));
        } catch (Throwable $exception) {
            AnswerSettlingFailedActionEvent::dispatch($exception, $answer, $status);

            throw $exception;
        }

        AnswerSettledActionEvent::dispatch($result);

        return $result;
    }

    /**
     * @param  array<string, int>|null  $usage
     */
    private function perform(MessageModel $answer, AnswerStatus $status, ?string $content = null, ?string $failure = null, ?array $usage = null): MessageModel
    {
        $current = MessageModel::query()->whereKey($answer->getKey())->lockForUpdate()->firstOrFail();

        if ($current->status === null || $current->status->settled()) {
            return $current;
        }

        $current->status = $status;
        $current->content = $content ?? $current->content;
        $current->failure = $failure;
        $current->usage = $usage ?? $current->usage;
        $current->save();

        return $current;
    }
}
