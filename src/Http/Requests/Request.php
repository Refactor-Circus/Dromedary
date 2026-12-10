<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Http\Requests;

use RefactorCircus\Dromedary\Domains\Source\Services\SourceAccess;
use RefactorCircus\Dromedary\Domains\Source\Services\SourceRegistry;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Dromedary\Support\Authorization\DromedaryAbilities;
use RefactorCircus\Keystone\Http\Requests\Request as KeystoneRequest;

/**
 * Base of Dromedary's HTTP requests: Keystone's, with the checks every
 * domain shares.
 */
abstract class Request extends KeystoneRequest
{
    /**
     * Whether the caller holds the ability configured under
     * `dromedary.abilities.{key}`; everyone does while authorization is off.
     */
    protected function holds(string $key): bool
    {
        return $this->authorizer()->allows($this->user(), DromedaryAbilities::name($key));
    }

    /**
     * Whether the caller may query the source.
     */
    protected function mayQuery(Source $source): bool
    {
        return app(SourceAccess::class)->allows($this->user(), $source);
    }

    /**
     * A configured source by key; an unknown one answers as not found.
     */
    protected function sourceNamed(mixed $key): Source
    {
        return app(SourceRegistry::class)->find(is_string($key) ? $key : '');
    }

    /**
     * The keys of the configured sources the caller may query.
     *
     * @return list<string>
     */
    protected function queryableSources(): array
    {
        return array_keys(array_filter(app(SourceRegistry::class)->all(), $this->mayQuery(...)));
    }
}
