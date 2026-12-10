<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Contracts;

use RefactorCircus\Dromedary\Domains\Source\Exceptions\QueryRejectedException;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;

/**
 * Decides whether a statement may be sent to a source at all.
 */
interface StatementGuard
{
    /**
     * The statement as it will be executed: comments removed, no trailing
     * semicolon.
     *
     * @throws QueryRejectedException when the statement is anything but a single read of what the source offers.
     */
    public function check(Source $source, string $sql): string;
}
