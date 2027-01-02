<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Dromedary\Domains\Conversation\Enums\AnswerStatus;
use RefactorCircus\Dromedary\Domains\Conversation\Events\AnswerVerifiedActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Events\AnswerVerifyingActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Events\AnswerVerifyingFailedActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;
use RefactorCircus\Dromedary\Domains\Conversation\Models\StepModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\CreateVerifiedQueryAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\CreateVerifiedQueryData;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\VerifiedQueryModel;
use RefactorCircus\Dromedary\Domains\Source\Services\SourceRegistry;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Mark an answer correct: its question and the query of its last successful query become a verified query of the source.
 */
final class VerifyAnswerAction extends Action
{
    public function __construct(
        private readonly SourceRegistry $sources,
        private readonly CreateVerifiedQueryAction $create,
    ) {}

    protected function handle(MessageModel $answer): VerifiedQueryModel
    {
        AnswerVerifyingActionEvent::dispatch($answer);

        try {
            $result = DB::transaction(fn (): VerifiedQueryModel => $this->perform($answer));
        } catch (Throwable $exception) {
            AnswerVerifyingFailedActionEvent::dispatch($exception, $answer);

            throw $exception;
        }

        AnswerVerifiedActionEvent::dispatch($answer, $result);

        return $result;
    }

    private function perform(MessageModel $answer): VerifiedQueryModel
    {
        if (! $answer->isAnswer() || $answer->status !== AnswerStatus::Answered) {
            throw ValidationException::withMessages(['answer' => 'Only an answered question can be marked correct.']);
        }

        if ($answer->verified_at !== null) {
            throw ValidationException::withMessages(['answer' => 'This answer is already marked correct.']);
        }

        $step = StepModel::query()
            ->where('message_id', $answer->id)
            ->where('tool', 'run-query')
            ->whereNull('error')
            ->orderByDesc('position')
            ->first();

        $question = $answer->question();

        if ($step === null || $step->input === null || $question === null || $question->content === null) {
            throw ValidationException::withMessages(['answer' => 'This answer ran no successful query to keep.']);
        }

        /** @var VerifiedQueryModel $query */
        $query = $this->create->execute(
            $this->sources->find($answer->conversation->source),
            new CreateVerifiedQueryData($question->content, $step->input),
        );

        $answer->verified_at = now();
        $answer->save();

        return $query;
    }
}
