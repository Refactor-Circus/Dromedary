<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \RefactorCircus\Dromedary\Dromedary
 */
class Dromedary extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \RefactorCircus\Dromedary\Dromedary::class;
    }
}
