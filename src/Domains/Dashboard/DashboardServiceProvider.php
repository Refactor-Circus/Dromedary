<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard;

use RefactorCircus\Keystone\Support\ServiceProvider;

/**
 * Charts and the dashboards they are pinned to.
 */
class DashboardServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        $this->loadApiRoutesFrom(__DIR__.'/routes.php');
    }
}
