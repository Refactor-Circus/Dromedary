<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Actions;

use Illuminate\Contracts\Pagination\CursorPaginator;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\ListTableNotesData;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\TableNotesListedActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\TableNotesListingActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\TableNotesListingFailedActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\TableNoteModel;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * The table notes of a source, a cursor page at a time.
 */
final class ListTableNotesAction extends Action
{
    /**
     * @return CursorPaginator<int, TableNoteModel>
     */
    protected function handle(Source $source, ListTableNotesData $data = new ListTableNotesData): CursorPaginator
    {
        TableNotesListingActionEvent::dispatch($source);

        try {
            $result = $this->perform($source, $data);
        } catch (Throwable $exception) {
            TableNotesListingFailedActionEvent::dispatch($exception, $source);

            throw $exception;
        }

        TableNotesListedActionEvent::dispatch($source);

        return $result;
    }

    /**
     * @return CursorPaginator<int, TableNoteModel>
     */
    private function perform(Source $source, ListTableNotesData $data = new ListTableNotesData): CursorPaginator
    {
        return TableNoteModel::query()->where('source', $source->key)->orderBy('table_name')->cursorPaginate($data->perPage, ['*'], 'cursor', $data->cursor);
    }
}
