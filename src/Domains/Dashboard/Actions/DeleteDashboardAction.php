<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Actions;

use Illuminate\Support\Facades\DB;
use RefactorCircus\Dromedary\Domains\Dashboard\Events\DashboardDeletedActionEvent;
use RefactorCircus\Dromedary\Domains\Dashboard\Events\DashboardDeletingActionEvent;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\DashboardModel;
use RefactorCircus\Keystone\Actions\Action;

/**
 * Delete a dashboard. Its charts stay with their answers.
 */
final class DeleteDashboardAction extends Action
{
    protected function handle(DashboardModel $dashboard): void
    {
        DashboardDeletingActionEvent::dispatch($dashboard);

        DB::transaction(function () use ($dashboard): void {
            $this->perform($dashboard);
        });

        DashboardDeletedActionEvent::dispatch($dashboard);
    }

    private function perform(DashboardModel $dashboard): void
    {
        $dashboard->delete();
    }
}
