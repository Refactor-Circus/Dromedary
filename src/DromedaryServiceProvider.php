<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use RefactorCircus\Dromedary\Domains\DomainServiceProvider;
use RefactorCircus\Dromedary\Mcp\DromedaryServer;
use RefactorCircus\Dromedary\Support\AskLimiter;
use RefactorCircus\Dromedary\Support\Authorization\DromedaryAbilities;
use RefactorCircus\Keen\Facades\Keen;
use RefactorCircus\Keystone\Auth\Authorizer;
use RefactorCircus\Keystone\Authorization\Abilities;
use RefactorCircus\Keystone\Packages\Package;
use RefactorCircus\Keystone\Support\PackageServiceProvider;

class DromedaryServiceProvider extends PackageServiceProvider
{
    protected function definition(): Package
    {
        return Package::make('dromedary', __NAMESPACE__)
            ->label('Dromedary')
            ->server(DromedaryServer::class)
            ->feature('api', config: 'routes.enabled', default: true)
            ->feature('mcp', config: 'mcp.web.enabled', default: true)
            ->feature('history.api', config: 'keen.history.routes', default: false, strict: true)
            ->feature('history.mcp', config: 'keen.history.mcp', default: false, strict: true)
            ->feature('cortex', config: 'cortex.enabled', default: true, everyone: true)
            ->feature('keen', config: 'audit.enabled', default: true, everyone: true)
            ->feature('spotlight', config: 'spotlight.enabled', default: true);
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

        // Dromedary serves its history route and tool through Keen, and decides who reads it.
        $this->registerHistoryRule();
        $this->loadApiRoutesFrom(static function (): void {
            Keen::historyRoutes('dromedary');
        });

        RateLimiter::for(AskLimiter::NAME, fn (Request $request): Limit => Limit::perMinute($this->app->make(AskLimiter::class)->perMinute())
            ->by(AskLimiter::key($request->user())));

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

    /**
     * Who may read Dromedary's history, which it serves through Keen. Guests are
     * refused. The whole history needs `dromedary.audit.view`; one record's
     * history needs `view` on it (`viewAny` on its class once it is gone).
     * With `dromedary.authorization.enabled` off every signed-in user may
     * read it.
     */
    private function registerHistoryRule(): void
    {
        Keen::authorizeHistory('dromedary', function (?Authenticatable $user, Model|string|null $subject): bool {
            if ($user === null) {
                return false;
            }

            $authorizer = Authorizer::for($this->package());

            if (! $authorizer->enabled()) {
                return true;
            }

            if ($subject === null) {
                return $authorizer->allows($user, DromedaryAbilities::name('view_audit'));
            }

            return Gate::forUser($user)->allows($subject instanceof Model ? 'view' : 'viewAny', $subject);
        });
    }
}
