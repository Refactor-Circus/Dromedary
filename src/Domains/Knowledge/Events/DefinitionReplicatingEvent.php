<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\DefinitionModel;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;

/**
 * The DefinitionModel `replicating` Eloquent event.
 */
final class DefinitionReplicatingEvent implements ModelLifecycleEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public DefinitionModel $definition) {}

    public function model(): Model
    {
        return $this->definition;
    }

    public function hook(): string
    {
        return 'replicating';
    }
}
