<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\UpdateTableNoteData;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\TableNoteModel;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `UpdateTableNoteAction` threw after it announced
 * `TableNoteUpdatingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class TableNoteUpdatingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public TableNoteModel $note,
        public UpdateTableNoteData $data,
    ) {}
}
