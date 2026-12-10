<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Exceptions;

use RefactorCircus\Dromedary\Exceptions\DromedaryException;
use Throwable;

/**
 * A statement the database refused or could not finish: a syntax error, an
 * unknown column, the statement timeout. Keeps the driver's exception.
 */
final class QueryFailedException extends DromedaryException
{
    protected int $status = 422;

    public static function forSource(string $source, Throwable $previous): self
    {
        return new self("Query on [{$source}] failed: ".$previous->getMessage(), 0, $previous);
    }
}
