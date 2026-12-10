<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Dromedary\Domains\Dashboard\Data\PinChartData;
use RefactorCircus\Dromedary\Domains\Dashboard\Events\ChartPinnedActionEvent;
use RefactorCircus\Dromedary\Domains\Dashboard\Events\ChartPinningActionEvent;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\ChartModel;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\DashboardModel;
use RefactorCircus\Keystone\Actions\Action;

/**
 * Pin a chart to a dashboard of the same source, after the charts already there.
 */
final class PinChartAction extends Action
{
    protected function handle(DashboardModel $dashboard, PinChartData $data): DashboardModel
    {
        ChartPinningActionEvent::dispatch($dashboard, $data);

        $result = DB::transaction(fn (): DashboardModel => $this->perform($dashboard, $data));

        ChartPinnedActionEvent::dispatch($result);

        return $result;
    }

    private function perform(DashboardModel $dashboard, PinChartData $data): DashboardModel
    {
        $chart = ChartModel::query()->where('uuid', $data->chart)->first();

        if ($chart === null || $chart->source !== $dashboard->source) {
            throw ValidationException::withMessages(['chart' => "That chart is not one of the source [{$dashboard->source}]."]);
        }

        if (! $dashboard->charts()->whereKey($chart->getKey())->exists()) {
            $position = $dashboard->charts()->max('position');

            $dashboard->charts()->attach($chart->getKey(), ['position' => is_numeric($position) ? (int) $position + 1 : 1]);
        }

        return $dashboard->load('charts');
    }
}
