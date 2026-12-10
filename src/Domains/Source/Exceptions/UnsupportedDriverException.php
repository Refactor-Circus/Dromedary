<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Exceptions;

use RefactorCircus\Dromedary\Exceptions\DromedaryException;

final class UnsupportedDriverException extends DromedaryException
{
    public static function forDriver(string $source, string $driver): self
    {
        return new self("Data source [{$source}] uses the [{$driver}] driver, which Dromedary cannot query read-only. Supported: mysql, mariadb, pgsql, sqlite.");
    }

    /**
     * @param  list<string>  $known
     */
    public static function forSourceDriver(string $source, string $driver, array $known): self
    {
        return new self("Data source [{$source}] has the driver [{$driver}], which no engine reads. Known: ".implode(', ', $known).'.');
    }

    public static function withoutStretch(string $source): self
    {
        return new self("Data source [{$source}] is an Elasticsearch source, which needs refactor-circus/stretch. Run: composer require refactor-circus/stretch");
    }
}
