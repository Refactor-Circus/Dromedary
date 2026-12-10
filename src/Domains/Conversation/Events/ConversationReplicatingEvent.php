<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Dromedary\Domains\Conversation\Models\ConversationModel;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;

/**
 * The ConversationModel `replicating` Eloquent event.
 */
final class ConversationReplicatingEvent implements ModelLifecycleEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public ConversationModel $conversation) {}

    public function model(): Model
    {
        return $this->conversation;
    }

    public function hook(): string
    {
        return 'replicating';
    }
}
