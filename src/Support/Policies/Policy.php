<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Support\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Dromedary\Support\Authorization\DromedaryAbilities;
use RefactorCircus\Keystone\Policies\Policy as KeystonePolicy;

/**
 * Shared checks of Dromedary's bundled policies: each asks a Dromedary
 * ability (by the name in `dromedary.abilities`) of the bound `Permissions`.
 */
abstract class Policy extends KeystonePolicy
{
    /**
     * Whether the user holds the ability configured under
     * `dromedary.abilities.{key}`. A user model that is not `Authenticatable`
     * holds none.
     */
    protected function holds(Model $user, string $key): bool
    {
        return $user instanceof Authenticatable && $this->allowsAbility($user, DromedaryAbilities::name($key));
    }
}
