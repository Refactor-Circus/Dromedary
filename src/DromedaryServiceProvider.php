<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary;

use Illuminate\Support\ServiceProvider;
use RefactorCircus\Dromedary\Console\Commands\DromedaryCommand;

class DromedaryServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/dromedary.php', 'dromedary');

        $this->app->singleton(Dromedary::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/dromedary.php');

        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/dromedary.php' => config_path('dromedary.php'),
        ], ['dromedary', 'dromedary-config']);

        $this->publishesMigrations([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], ['dromedary', 'dromedary-migrations']);

        $this->commands([
            DromedaryCommand::class,
        ]);
    }
}
