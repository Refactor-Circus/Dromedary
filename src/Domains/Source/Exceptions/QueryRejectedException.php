<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Exceptions;

use RefactorCircus\Dromedary\Exceptions\DromedaryException;

/**
 * A statement the guard refused before it reached the database. The message
 * says why, for the analyst to correct itself.
 */
final class QueryRejectedException extends DromedaryException
{
    protected int $status = 422;

    public static function because(string $reason): self
    {
        return new self("Query rejected: {$reason}");
    }
}
