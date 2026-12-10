<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Policies;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\VerifiedQueryModel;
use RefactorCircus\Dromedary\Support\Policies\Policy;

/**
 * Knowledge is shared per source: `view_knowledge` reads it, `manage_knowledge` changes it.
 */
class VerifiedQueryPolicy extends Policy
{
    public function viewAny(Model $user): bool
    {
        return $this->holds($user, 'view_knowledge');
    }

    public function view(Model $user, VerifiedQueryModel $query): bool
    {
        return $this->holds($user, 'view_knowledge');
    }

    public function create(Model $user): bool
    {
        return $this->holds($user, 'manage_knowledge');
    }

    public function update(Model $user, VerifiedQueryModel $query): bool
    {
        return $this->holds($user, 'manage_knowledge');
    }

    public function delete(Model $user, VerifiedQueryModel $query): bool
    {
        return $this->holds($user, 'manage_knowledge');
    }
}
