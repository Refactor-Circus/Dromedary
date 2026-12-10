<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains;

use Illuminate\Support\ServiceProvider;
use RefactorCircus\Dromedary\Domains\Analysis\AnalysisServiceProvider;
use RefactorCircus\Dromedary\Domains\Conversation\ConversationServiceProvider;
use RefactorCircus\Dromedary\Domains\Dashboard\DashboardServiceProvider;
use RefactorCircus\Dromedary\Domains\Knowledge\KnowledgeServiceProvider;
use RefactorCircus\Dromedary\Domains\Source\SourceServiceProvider;

/**
 * Registers every domain module's service provider.
 */
class DomainServiceProvider extends ServiceProvider
{
    /**
     * @var list<class-string<ServiceProvider>>
     */
    private const array PROVIDERS = [
        SourceServiceProvider::class,
        KnowledgeServiceProvider::class,
        AnalysisServiceProvider::class,
        ConversationServiceProvider::class,
        DashboardServiceProvider::class,
    ];

    public function register(): void
    {
        foreach (self::PROVIDERS as $provider) {
            $this->app->register($provider);
        }
    }
}
