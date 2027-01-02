<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Actions;

use Illuminate\Contracts\Pagination\CursorPaginator;
use RefactorCircus\Dromedary\Domains\Chart\Data\ListChartsData;
use RefactorCircus\Dromedary\Domains\Chart\Events\ChartsListedActionEvent;
use RefactorCircus\Dromedary\Domains\Chart\Events\ChartsListingActionEvent;
use RefactorCircus\Dromedary\Domains\Chart\Events\ChartsListingFailedActionEvent;
use RefactorCircus\Dromedary\Domains\Chart\Models\ChartModel;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * The saved charts, newest first.
 */
final class ListChartsAction extends Action
{
    /**
     * @param  list<string>|null  $sources  Only charts of these sources; null lists every source's.
     * @return CursorPaginator<int, ChartModel>
     */
    protected function handle(ListChartsData $data = new ListChartsData, ?array $sources = null): CursorPaginator
    {
        ChartsListingActionEvent::dispatch($data);

        try {
            $result = $this->perform($data, $sources);
        } catch (Throwable $exception) {
            ChartsListingFailedActionEvent::dispatch($exception, $data);

            throw $exception;
        }

        ChartsListedActionEvent::dispatch($data);

        return $result;
    }

    /**
     * @param  list<string>|null  $sources
     * @return CursorPaginator<int, ChartModel>
     */
    private function perform(ListChartsData $data, ?array $sources): CursorPaginator
    {
        $query = ChartModel::query()->whereNotNull('saved_at');

        if ($sources !== null) {
            $query->whereIn('source', $sources);
        }

        if ($data->source !== null && $data->source !== '') {
            $query->where('source', $data->source);
        }

        return $query->orderByDesc('saved_at')->orderByDesc('id')->cursorPaginate($data->perPage, ['*'], 'cursor', $data->cursor);
    }
}
