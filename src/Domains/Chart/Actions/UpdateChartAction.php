<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Dromedary\Domains\Chart\Data\UpdateChartData;
use RefactorCircus\Dromedary\Domains\Chart\Events\ChartUpdatedActionEvent;
use RefactorCircus\Dromedary\Domains\Chart\Events\ChartUpdatingActionEvent;
use RefactorCircus\Dromedary\Domains\Chart\Events\ChartUpdatingFailedActionEvent;
use RefactorCircus\Dromedary\Domains\Chart\Models\ChartModel;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Rename a chart, or change the period it shows by default.
 */
final class UpdateChartAction extends Action
{
    protected function handle(ChartModel $chart, UpdateChartData $data): ChartModel
    {
        ChartUpdatingActionEvent::dispatch($chart, $data);

        try {
            $result = DB::transaction(fn (): ChartModel => $this->perform($chart, $data));
        } catch (Throwable $exception) {
            ChartUpdatingFailedActionEvent::dispatch($exception, $chart, $data);

            throw $exception;
        }

        ChartUpdatedActionEvent::dispatch($result);

        return $result;
    }

    private function perform(ChartModel $chart, UpdateChartData $data): ChartModel
    {
        if (is_string($data->title)) {
            $chart->title = $data->title;
        }

        if (is_string($data->range)) {
            if ($chart->range === null) {
                throw ValidationException::withMessages(['range' => 'This chart\'s query takes no time range, so it has no period to change.']);
            }

            $chart->range = $data->range;
        }

        $chart->save();

        return $chart;
    }
}
