<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Actions;

use Illuminate\Support\Facades\DB;
use RefactorCircus\Dromedary\Domains\Chart\Events\UnsavedChartsDeletedActionEvent;
use RefactorCircus\Dromedary\Domains\Chart\Events\UnsavedChartsDeletingActionEvent;
use RefactorCircus\Dromedary\Domains\Chart\Events\UnsavedChartsDeletingFailedActionEvent;
use RefactorCircus\Dromedary\Domains\Chart\Models\ChartModel;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Delete the charts of answers that are going away, except the saved ones,
 * which stay without their answer.
 */
final class DeleteUnsavedChartsAction extends Action
{
    /**
     * @param  list<int>  $messages
     */
    protected function handle(array $messages): int
    {
        UnsavedChartsDeletingActionEvent::dispatch($messages);

        try {
            $result = DB::transaction(fn (): int => $this->perform($messages));
        } catch (Throwable $exception) {
            UnsavedChartsDeletingFailedActionEvent::dispatch($exception, $messages);

            throw $exception;
        }

        UnsavedChartsDeletedActionEvent::dispatch($result);

        return $result;
    }

    /**
     * @param  list<int>  $messages
     */
    private function perform(array $messages): int
    {
        if ($messages === []) {
            return 0;
        }

        $deleted = 0;

        foreach (ChartModel::query()->whereIn('message_id', $messages)->get() as $chart) {
            if ($chart->saved_at !== null) {
                $chart->message_id = null;
                $chart->save();

                continue;
            }

            $chart->delete();
            $deleted++;
        }

        return $deleted;
    }
}
