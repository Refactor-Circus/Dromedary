<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\TableNoteModel;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;

/**
 * The TableNoteModel `replicating` Eloquent event.
 */
final class TableNoteReplicatingEvent implements ModelLifecycleEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public TableNoteModel $tableNote) {}

    public function model(): Model
    {
        return $this->tableNote;
    }

    public function hook(): string
    {
        return 'replicating';
    }
}
