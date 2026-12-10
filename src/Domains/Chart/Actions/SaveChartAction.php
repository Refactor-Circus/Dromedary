<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RefactorCircus\Dromedary\Domains\Chart\Events\ChartSavedActionEvent;
use RefactorCircus\Dromedary\Domains\Chart\Events\ChartSavingActionEvent;
use RefactorCircus\Dromedary\Domains\Chart\Models\ChartModel;
use RefactorCircus\Keystone\Actions\Action;

/**
 * Save a chart: it outlives its conversation, is listed with the saved
 * charts, and is seen by everyone who may query its source.
 */
final class SaveChartAction extends Action
{
    protected function handle(ChartModel $chart, ?Authenticatable $by = null): ChartModel
    {
        ChartSavingActionEvent::dispatch($chart);

        $result = DB::transaction(fn (): ChartModel => $this->perform($chart, $by));

        ChartSavedActionEvent::dispatch($result);

        return $result;
    }

    private function perform(ChartModel $chart, ?Authenticatable $by): ChartModel
    {
        if ($chart->saved_at !== null) {
            return $chart;
        }

        $id = $by?->getAuthIdentifier();

        $chart->saved_at = Carbon::now();
        $chart->saved_by = is_int($id) || is_string($id) ? (string) $id : null;
        $chart->save();

        return $chart;
    }
}
