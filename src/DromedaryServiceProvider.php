<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use RefactorCircus\Dromedary\Domains\DomainServiceProvider;
use RefactorCircus\Dromedary\Mcp\DromedaryServer;
use RefactorCircus\Dromedary\Support\AskLimiter;
use RefactorCircus\Dromedary\Support\Authorization\DromedaryAbilities;
use RefactorCircus\Keystone\Authorization\Abilities;
use RefactorCircus\Keystone\Packages\Package;
use RefactorCircus\Keystone\Support\PackageServiceProvider;

class DromedaryServiceProvider extends PackageServiceProvider
{
    protected function definition(): Package
    {
        return Package::make('dromedary', __NAMESPACE__)->label('Dromedary')->server(DromedaryServer::class);
    }

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/dromedary.php', 'dromedary');

        $this->registerPackage();

        $this->app->singleton(Dromedary::class);

        $this->app->register(DomainServiceProvider::class);
    }

    public function boot(): void
    {
        DromedaryAbilities::define($this->app->make(Abilities::class));

        $this->registerPolicies();
        $this->registerNotFoundResponses();
        $this->registerMcpServer();
        $this->registerCortex();

        RateLimiter::for(AskLimiter::NAME, fn (Request $request): Limit => Limit::perMinute($this->app->make(AskLimiter::class)->perMinute())
            ->by(AskLimiter::key($request->user())));

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/dromedary.php' => config_path('dromedary.php'),
        ], ['dromedary', 'dromedary-config']);

        $this->publishesMigrations([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], ['dromedary', 'dromedary-migrations']);
    }
}
