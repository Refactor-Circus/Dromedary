<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;
use RefactorCircus\Dromedary\Support\Policies\Policy;

/**
 * A message follows its conversation. Marking an answer correct also needs `manage_knowledge`.
 */
class MessagePolicy extends Policy
{
    public function view(Model $user, MessageModel $message): bool
    {
        return $this->allowsOn($this->authenticatable($user), 'view', $message->conversation);
    }

    public function update(Model $user, MessageModel $message): bool
    {
        return $this->allowsOn($this->authenticatable($user), 'update', $message->conversation);
    }

    public function verify(Model $user, MessageModel $message): bool
    {
        return $this->view($user, $message) && $this->holds($user, 'manage_knowledge');
    }

    private function authenticatable(Model $user): ?Authenticatable
    {
        return $user instanceof Authenticatable ? $user : null;
    }
}
