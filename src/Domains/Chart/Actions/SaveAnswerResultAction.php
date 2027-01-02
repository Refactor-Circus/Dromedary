<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Dromedary\Domains\Chart\Events\AnswerResultSavedActionEvent;
use RefactorCircus\Dromedary\Domains\Chart\Events\AnswerResultSavingActionEvent;
use RefactorCircus\Dromedary\Domains\Chart\Events\AnswerResultSavingFailedActionEvent;
use RefactorCircus\Dromedary\Domains\Chart\Models\ChartModel;
use RefactorCircus\Dromedary\Domains\Chart\Support\ChartSpec;
use RefactorCircus\Dromedary\Domains\Conversation\Enums\AnswerStatus;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;
use RefactorCircus\Dromedary\Domains\Conversation\Models\StepModel;
use RefactorCircus\Dromedary\Domains\Source\Services\QueryRunner;
use RefactorCircus\Dromedary\Domains\Source\Services\SourceRegistry;
use RefactorCircus\Dromedary\Domains\Source\Support\TimeRange;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Save what an answer found, without a drawing: the rows of its last
 * successful query, kept as a saved chart whose spec says to show them as a
 * table (one cell of which is a figure). It is how an answer that needed no
 * chart, such as a count, gets onto a dashboard.
 */
final class SaveAnswerResultAction extends Action
{
    public function __construct(
        private readonly SourceRegistry $sources,
        private readonly QueryRunner $runner,
    ) {}

    protected function handle(MessageModel $answer, ?Authenticatable $by = null): ChartModel
    {
        AnswerResultSavingActionEvent::dispatch($answer);

        try {
            $result = DB::transaction(fn (): ChartModel => $this->perform($answer, $by));
        } catch (Throwable $exception) {
            AnswerResultSavingFailedActionEvent::dispatch($exception, $answer);

            throw $exception;
        }

        AnswerResultSavedActionEvent::dispatch($result);

        return $result;
    }

    private function perform(MessageModel $answer, ?Authenticatable $by): ChartModel
    {
        if (! $answer->isAnswer() || $answer->status !== AnswerStatus::Answered) {
            throw ValidationException::withMessages(['answer' => 'Only an answered question has a result to save.']);
        }

        $step = StepModel::query()
            ->where('message_id', $answer->id)
            ->where('tool', 'run-query')
            ->whereNull('error')
            ->orderByDesc('position')
            ->first();

        $question = $answer->question();

        if ($step === null || $step->input === null || $question === null || $question->content === null) {
            throw ValidationException::withMessages(['answer' => 'This answer ran no successful query to save.']);
        }

        $source = $this->sources->find($answer->conversation->source);
        $id = $by?->getAuthIdentifier();

        return ChartModel::query()->create([
            'message_id' => $answer->id,
            'source' => $source->key,
            'title' => mb_substr($question->content, 0, 255),
            'spec' => ChartSpec::TABLE,
            'query' => $step->input,
            // The step does not keep the period it ran for.
            'range' => $this->runner->ranged($source, $step->input) ? TimeRange::DEFAULT : null,
            'saved_at' => Carbon::now(),
            'saved_by' => is_int($id) || is_string($id) ? (string) $id : null,
        ]);
    }
}
