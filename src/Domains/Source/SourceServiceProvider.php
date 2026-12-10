<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source;

use RefactorCircus\Dromedary\Domains\Source\Console\Commands\SchemaCommand;
use RefactorCircus\Dromedary\Domains\Source\Contracts\SchemaReader;
use RefactorCircus\Dromedary\Domains\Source\Contracts\SearchClient;
use RefactorCircus\Dromedary\Domains\Source\Contracts\StatementGuard;
use RefactorCircus\Dromedary\Domains\Source\Services\CachedSchemaReader;
use RefactorCircus\Dromedary\Domains\Source\Services\Engines;
use RefactorCircus\Dromedary\Domains\Source\Services\QueryGuard;
use RefactorCircus\Dromedary\Domains\Source\Services\SourceAccess;
use RefactorCircus\Dromedary\Domains\Source\Services\SourceRegistry;
use RefactorCircus\Dromedary\Domains\Source\Services\StretchSearchClient;
use RefactorCircus\Keystone\Support\ServiceProvider;
use RefactorCircus\Stretch\Stretch;

/**
 * The configured data sources, their schema, and the only path a query takes to them.
 */
class SourceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Config state only: safe to share for the life of the application.
        $this->app->singleton(SourceRegistry::class);
        $this->app->singleton(SourceAccess::class);
        $this->app->singleton(Engines::class);

        $this->app->bind(SchemaReader::class, CachedSchemaReader::class);
        $this->app->bind(StatementGuard::class, QueryGuard::class);

        // Stretch is optional: without it an Elasticsearch source is refused
        // with the command that installs it.
        if (class_exists(Stretch::class)) {
            $this->app->bind(SearchClient::class, fn (): SearchClient => new StretchSearchClient($this->app->make('stretch')));
        }
    }

    public function boot(): void
    {
        $this->loadApiRoutesFrom(__DIR__.'/routes.php');

        if ($this->app->runningInConsole()) {
            $this->commands([SchemaCommand::class]);
        }
    }
}
