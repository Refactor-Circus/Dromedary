<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Dromedary\Domains\Conversation\Models\StepModel;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;

/**
 * The StepModel `replicating` Eloquent event.
 */
final class StepReplicatingEvent implements ModelLifecycleEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public StepModel $step) {}

    public function model(): Model
    {
        return $this->step;
    }

    public function hook(): string
    {
        return 'replicating';
    }
}
