<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Exceptions;

use RefactorCircus\Dromedary\Exceptions\DromedaryException;

final class SourceException extends DromedaryException
{
    protected int $status = 404;

    public static function forKey(string $key): self
    {
        return new self("No data source [{$key}] is configured. List the sources to see the ones there are.");
    }

    public static function withoutIndices(string $key): self
    {
        return new self("Data source [{$key}] is an Elasticsearch source and lists no indices. Name the indices, aliases or patterns it offers under `only`.");
    }
}
