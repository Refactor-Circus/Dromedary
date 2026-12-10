<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Contracts;

use Illuminate\Database\ConnectionInterface;

/**
 * What differs between databases when querying read-only: how a read-only
 * transaction with a statement timeout is opened and closed, and how an
 * identifier is quoted.
 */
interface Dialect
{
    /**
     * The name the analyst is told it is writing SQL for.
     */
    public function name(): string;

    /**
     * Open a read-only transaction whose statements stop after the timeout.
     */
    public function open(ConnectionInterface $connection, int $timeoutMs): void;

    /**
     * Roll the transaction back; nothing a query did may stay.
     */
    public function close(ConnectionInterface $connection): void;

    public function quote(string $identifier): string;
}
