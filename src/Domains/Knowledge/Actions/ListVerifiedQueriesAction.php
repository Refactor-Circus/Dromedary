<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Actions;

use Illuminate\Contracts\Pagination\CursorPaginator;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\ListVerifiedQueriesData;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\VerifiedQueriesListedActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\VerifiedQueriesListingActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\VerifiedQueriesListingFailedActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\VerifiedQueryModel;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * The verified querys of a source, a cursor page at a time.
 */
final class ListVerifiedQueriesAction extends Action
{
    /**
     * @return CursorPaginator<int, VerifiedQueryModel>
     */
    protected function handle(Source $source, ListVerifiedQueriesData $data = new ListVerifiedQueriesData): CursorPaginator
    {
        VerifiedQueriesListingActionEvent::dispatch($source);

        try {
            $result = $this->perform($source, $data);
        } catch (Throwable $exception) {
            VerifiedQueriesListingFailedActionEvent::dispatch($exception, $source);

            throw $exception;
        }

        VerifiedQueriesListedActionEvent::dispatch($source);

        return $result;
    }

    /**
     * @return CursorPaginator<int, VerifiedQueryModel>
     */
    private function perform(Source $source, ListVerifiedQueriesData $data = new ListVerifiedQueriesData): CursorPaginator
    {
        return VerifiedQueryModel::query()->where('source', $source->key)->orderByDesc('id')->cursorPaginate($data->perPage, ['*'], 'cursor', $data->cursor);
    }
}
