<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Actions;

use Illuminate\Support\Facades\DB;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\TableNoteDeletedActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\TableNoteDeletingActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\TableNoteDeletingFailedActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\TableNoteModel;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Delete a table note.
 */
final class DeleteTableNoteAction extends Action
{
    protected function handle(TableNoteModel $note): void
    {
        TableNoteDeletingActionEvent::dispatch($note);

        try {
            DB::transaction(function () use ($note): void {
                $this->perform($note);
            });
        } catch (Throwable $exception) {
            TableNoteDeletingFailedActionEvent::dispatch($exception, $note);

            throw $exception;
        }

        TableNoteDeletedActionEvent::dispatch($note);
    }

    private function perform(TableNoteModel $note): void
    {
        $note->delete();
    }
}
