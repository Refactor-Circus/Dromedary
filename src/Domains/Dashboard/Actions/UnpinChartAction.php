<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Actions;

use Illuminate\Support\Facades\DB;
use RefactorCircus\Dromedary\Domains\Dashboard\Events\ChartUnpinnedActionEvent;
use RefactorCircus\Dromedary\Domains\Dashboard\Events\ChartUnpinningActionEvent;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\ChartModel;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\DashboardModel;
use RefactorCircus\Keystone\Actions\Action;

/**
 * Take a chart off a dashboard.
 */
final class UnpinChartAction extends Action
{
    protected function handle(DashboardModel $dashboard, ChartModel $chart): DashboardModel
    {
        ChartUnpinningActionEvent::dispatch($dashboard, $chart);

        $result = DB::transaction(fn (): DashboardModel => $this->perform($dashboard, $chart));

        ChartUnpinnedActionEvent::dispatch($result);

        return $result;
    }

    private function perform(DashboardModel $dashboard, ChartModel $chart): DashboardModel
    {
        $dashboard->charts()->detach($chart->getKey());

        return $dashboard->load('charts');
    }
}
