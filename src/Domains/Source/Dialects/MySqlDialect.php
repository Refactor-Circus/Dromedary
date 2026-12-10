<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Dialects;

use Illuminate\Database\ConnectionInterface;
use RefactorCircus\Dromedary\Domains\Source\Contracts\Dialect;

final class MySqlDialect implements Dialect
{
    public function __construct(private readonly bool $mariaDb = false) {}

    public function name(): string
    {
        return $this->mariaDb ? 'MariaDB' : 'MySQL';
    }

    public function open(ConnectionInterface $connection, int $timeoutMs): void
    {
        // MySQL counts in milliseconds, MariaDB in seconds.
        // Built from an integer alone, so there is nothing to inject.
        $timeout = $this->mariaDb
            ? 'SET SESSION max_statement_time = '.max(1, (int) ceil($timeoutMs / 1000))
            : 'SET SESSION MAX_EXECUTION_TIME = '.$timeoutMs;

        $connection->unprepared($timeout); // @phpstan-ignore argument.type
        $connection->unprepared('START TRANSACTION READ ONLY');
    }

    public function close(ConnectionInterface $connection): void
    {
        $connection->unprepared('ROLLBACK');
    }

    public function quote(string $identifier): string
    {
        return '`'.str_replace('`', '``', $identifier).'`';
    }
}
