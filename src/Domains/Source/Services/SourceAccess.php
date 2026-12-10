<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Services;

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Auth\Authenticatable;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Dromedary\Support\Authorization\DromedaryAbilities;
use RefactorCircus\Keystone\Auth\Authorizer;
use RefactorCircus\Keystone\Packages\PackageRegistry;

/**
 * Who may query which source: whoever holds the `query` ability, unless the
 * Gate ability `dromedary.sources.query:{key}` exists and says no for that
 * source. Everyone, while `dromedary.authorization.enabled` is off.
 */
final class SourceAccess
{
    public function __construct(
        private readonly PackageRegistry $packages,
        private readonly Gate $gate,
    ) {}

    public function allows(?Authenticatable $user, Source $source): bool
    {
        $authorizer = Authorizer::for($this->packages->get('dromedary'));

        if (! $authorizer->enabled()) {
            return true;
        }

        if ($user === null || ! $authorizer->allows($user, DromedaryAbilities::name('query'))) {
            return false;
        }

        $ability = DromedaryAbilities::QUERY.':'.$source->key;

        return ! $this->gate->has($ability) || $this->gate->forUser($user)->allows($ability);
    }
}
