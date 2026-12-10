<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart;

use RefactorCircus\Keystone\Support\ServiceProvider;

/**
 * Charts the analyst rendered: shown with the rows their query returns now,
 * and saved to be kept and placed on a dashboard elsewhere.
 */
class ChartServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        $this->loadApiRoutesFrom(__DIR__.'/routes.php');
    }
}
