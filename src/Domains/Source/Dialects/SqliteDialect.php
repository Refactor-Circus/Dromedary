<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Dialects;

use Illuminate\Database\ConnectionInterface;
use RefactorCircus\Dromedary\Domains\Source\Contracts\Dialect;

final class SqliteDialect implements Dialect
{
    public function name(): string
    {
        return 'SQLite';
    }

    public function open(ConnectionInterface $connection, int $timeoutMs): void
    {
        // SQLite has no statement timeout; `query_only` refuses every write.
        $connection->unprepared('PRAGMA query_only = ON');
        $connection->unprepared('BEGIN');
    }

    public function close(ConnectionInterface $connection): void
    {
        try {
            $connection->unprepared('ROLLBACK');
        } finally {
            $connection->unprepared('PRAGMA query_only = OFF');
        }
    }

    public function quote(string $identifier): string
    {
        return '"'.str_replace('"', '""', $identifier).'"';
    }
}
