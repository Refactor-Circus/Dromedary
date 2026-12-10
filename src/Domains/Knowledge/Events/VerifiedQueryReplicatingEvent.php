<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\VerifiedQueryModel;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;

/**
 * The VerifiedQueryModel `replicating` Eloquent event.
 */
final class VerifiedQueryReplicatingEvent implements ModelLifecycleEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public VerifiedQueryModel $verifiedQuery) {}

    public function model(): Model
    {
        return $this->verifiedQuery;
    }

    public function hook(): string
    {
        return 'replicating';
    }
}
