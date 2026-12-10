<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\CreateTableNoteData;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

final class TableNoteCreatingActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public Source $source,
        public CreateTableNoteData $data,
    ) {}
}
