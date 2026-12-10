<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\UpdateTableNoteData;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\TableNoteModel;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

final class TableNoteUpdatingActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public TableNoteModel $note,
        public UpdateTableNoteData $data,
    ) {}
}
