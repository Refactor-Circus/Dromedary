<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Policies;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Dromedary\Domains\Conversation\Models\ConversationModel;
use RefactorCircus\Dromedary\Support\Policies\Policy;

/**
 * People read and delete their own conversations; `view_any_conversation` opens everyone's. Starting one needs `query`.
 */
class ConversationPolicy extends Policy
{
    public function viewAny(Model $user): bool
    {
        return true;
    }

    public function view(Model $user, ConversationModel $conversation): bool
    {
        return $conversation->ownedBy($user) || $this->holds($user, 'view_any_conversation');
    }

    public function create(Model $user): bool
    {
        return $this->holds($user, 'query');
    }

    public function update(Model $user, ConversationModel $conversation): bool
    {
        return $conversation->ownedBy($user) && $this->holds($user, 'query');
    }

    public function delete(Model $user, ConversationModel $conversation): bool
    {
        return $this->view($user, $conversation);
    }
}
