<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Actions;

use Illuminate\Support\Facades\DB;
use RefactorCircus\Dromedary\Domains\Dashboard\Data\UpdateDashboardData;
use RefactorCircus\Dromedary\Domains\Dashboard\Events\DashboardUpdatedActionEvent;
use RefactorCircus\Dromedary\Domains\Dashboard\Events\DashboardUpdatingActionEvent;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\DashboardModel;
use RefactorCircus\Keystone\Actions\Action;

/**
 * Rename a dashboard.
 */
final class UpdateDashboardAction extends Action
{
    protected function handle(DashboardModel $dashboard, UpdateDashboardData $data): DashboardModel
    {
        DashboardUpdatingActionEvent::dispatch($dashboard, $data);

        $result = DB::transaction(fn (): DashboardModel => $this->perform($dashboard, $data));

        DashboardUpdatedActionEvent::dispatch($result);

        return $result;
    }

    private function perform(DashboardModel $dashboard, UpdateDashboardData $data): DashboardModel
    {
        $dashboard->name = $data->name;
        $dashboard->save();

        return $dashboard;
    }
}
