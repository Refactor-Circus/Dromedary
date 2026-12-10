<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Actions;

use Illuminate\Support\Facades\DB;
use RefactorCircus\Dromedary\Domains\Conversation\Data\RecordStepData;
use RefactorCircus\Dromedary\Domains\Conversation\Events\StepRecordedActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Events\StepRecordingActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;
use RefactorCircus\Dromedary\Domains\Conversation\Models\StepModel;
use RefactorCircus\Keystone\Actions\Action;

/**
 * Record one tool call of an analysis as a step of its answer.
 */
final class RecordStepAction extends Action
{
    protected function handle(MessageModel $answer, RecordStepData $data): StepModel
    {
        StepRecordingActionEvent::dispatch($answer, $data);

        $result = DB::transaction(fn (): StepModel => $this->perform($answer, $data));

        StepRecordedActionEvent::dispatch($result);

        return $result;
    }

    private function perform(MessageModel $answer, RecordStepData $data): StepModel
    {
        return StepModel::query()->create([
            'message_id' => $answer->id,
            'position' => (int) StepModel::query()->where('message_id', $answer->id)->max('position') + 1,
            'tool' => $data->tool,
            'input' => $data->input,
            'row_count' => $data->rowCount,
            'duration_ms' => $data->durationMs,
            'error' => $data->error,
        ]);
    }
}
