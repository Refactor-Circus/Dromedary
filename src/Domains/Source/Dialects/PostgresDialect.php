<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Dialects;

use Illuminate\Database\ConnectionInterface;
use RefactorCircus\Dromedary\Domains\Source\Contracts\Dialect;

final class PostgresDialect implements Dialect
{
    public function name(): string
    {
        return 'PostgreSQL';
    }

    public function open(ConnectionInterface $connection, int $timeoutMs): void
    {
        $connection->unprepared('BEGIN TRANSACTION READ ONLY');
        // Built from an integer alone, so there is nothing to inject.
        $timeout = 'SET LOCAL statement_timeout = '.$timeoutMs;

        $connection->unprepared($timeout); // @phpstan-ignore argument.type
    }

    public function close(ConnectionInterface $connection): void
    {
        $connection->unprepared('ROLLBACK');
    }

    public function quote(string $identifier): string
    {
        return '"'.str_replace('"', '""', $identifier).'"';
    }
}
