<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use RefactorCircus\Dromedary\DromedaryServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            DromedaryServiceProvider::class,
        ];
    }
}
