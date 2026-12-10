<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Actions;

use Illuminate\Support\Facades\DB;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\UpdateTableNoteData;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\TableNoteUpdatedActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\TableNoteUpdatingActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\TableNoteModel;
use RefactorCircus\Keystone\Actions\Action;

/**
 * Change a table note.
 */
final class UpdateTableNoteAction extends Action
{
    protected function handle(TableNoteModel $note, UpdateTableNoteData $data): TableNoteModel
    {
        TableNoteUpdatingActionEvent::dispatch($note, $data);

        $result = DB::transaction(fn (): TableNoteModel => $this->perform($note, $data));

        TableNoteUpdatedActionEvent::dispatch($result);

        return $result;
    }

    private function perform(TableNoteModel $note, UpdateTableNoteData $data): TableNoteModel
    {
        $note->note = $data->note;
        $note->save();

        return $note;
    }
}
