<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Actions;

use Illuminate\Contracts\Pagination\CursorPaginator;
use RefactorCircus\Dromedary\Domains\Dashboard\Data\ListDashboardsData;
use RefactorCircus\Dromedary\Domains\Dashboard\Events\DashboardsListedActionEvent;
use RefactorCircus\Dromedary\Domains\Dashboard\Events\DashboardsListingActionEvent;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\DashboardModel;
use RefactorCircus\Keystone\Actions\Action;

/**
 * Dashboards by name, a cursor page at a time.
 */
final class ListDashboardsAction extends Action
{
    /**
     * @return CursorPaginator<int, DashboardModel>
     */
    protected function handle(ListDashboardsData $data = new ListDashboardsData): CursorPaginator
    {
        DashboardsListingActionEvent::dispatch($data);

        $result = $this->perform($data);

        DashboardsListedActionEvent::dispatch($data);

        return $result;
    }

    /**
     * @return CursorPaginator<int, DashboardModel>
     */
    private function perform(ListDashboardsData $data = new ListDashboardsData): CursorPaginator
    {
        $query = DashboardModel::query()->withCount('charts');

        if ($data->source !== null && $data->source !== '') {
            $query->where('source', $data->source);
        }

        return $query->orderBy('name')->orderBy('id')->cursorPaginate($data->perPage, ['*'], 'cursor', $data->cursor);
    }
}
