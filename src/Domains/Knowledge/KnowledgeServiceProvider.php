<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge;

use RefactorCircus\Dromedary\Domains\Knowledge\Contracts\Retriever;
use RefactorCircus\Dromedary\Domains\Knowledge\Services\KeywordRetriever;
use RefactorCircus\Keystone\Support\ServiceProvider;

/**
 * What Dromedary has been taught about each source.
 */
class KnowledgeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(Retriever::class, KeywordRetriever::class);
    }

    public function boot(): void
    {
        $this->loadApiRoutesFrom(__DIR__.'/routes.php');
    }
}
