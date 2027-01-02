<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Actions;

use Illuminate\Support\Facades\DB;
use RefactorCircus\Dromedary\Domains\Chart\Events\ChartUnsavedActionEvent;
use RefactorCircus\Dromedary\Domains\Chart\Events\ChartUnsavingActionEvent;
use RefactorCircus\Dromedary\Domains\Chart\Events\ChartUnsavingFailedActionEvent;
use RefactorCircus\Dromedary\Domains\Chart\Models\ChartModel;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Stop keeping a chart. It goes back to being part of its answer; one whose
 * conversation is gone is deleted.
 */
final class UnsaveChartAction extends Action
{
    protected function handle(ChartModel $chart): ChartModel
    {
        ChartUnsavingActionEvent::dispatch($chart);

        try {
            $result = DB::transaction(fn (): ChartModel => $this->perform($chart));
        } catch (Throwable $exception) {
            ChartUnsavingFailedActionEvent::dispatch($exception, $chart);

            throw $exception;
        }

        ChartUnsavedActionEvent::dispatch($result);

        return $result;
    }

    private function perform(ChartModel $chart): ChartModel
    {
        $chart->saved_at = null;
        $chart->saved_by = null;

        if ($chart->message_id === null) {
            $chart->delete();

            return $chart;
        }

        $chart->save();

        return $chart;
    }
}
