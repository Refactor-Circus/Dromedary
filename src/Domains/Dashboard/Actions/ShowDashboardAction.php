<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Actions;

use RefactorCircus\Dromedary\Domains\Dashboard\Events\DashboardShowingActionEvent;
use RefactorCircus\Dromedary\Domains\Dashboard\Events\DashboardShownActionEvent;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\DashboardModel;
use RefactorCircus\Keystone\Actions\Action;

/**
 * A dashboard with its pinned charts, in order.
 */
final class ShowDashboardAction extends Action
{
    protected function handle(DashboardModel $dashboard): DashboardModel
    {
        DashboardShowingActionEvent::dispatch($dashboard);

        $result = $this->perform($dashboard);

        DashboardShownActionEvent::dispatch($dashboard);

        return $result;
    }

    private function perform(DashboardModel $dashboard): DashboardModel
    {
        return $dashboard->loadMissing('charts');
    }
}
