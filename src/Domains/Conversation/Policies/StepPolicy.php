<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Dromedary\Domains\Conversation\Models\StepModel;
use RefactorCircus\Dromedary\Support\Policies\Policy;

/**
 * A step follows its message.
 */
class StepPolicy extends Policy
{
    public function view(Model $user, StepModel $step): bool
    {
        return $user instanceof Authenticatable && $this->allowsOn($user, 'view', $step->message);
    }
}
