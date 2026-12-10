<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Analysis;

use Illuminate\Contracts\Events\Dispatcher;
use RefactorCircus\Cortex\Domains\ConcreteAgent\Services\AgentRegistry;
use RefactorCircus\Dromedary\Domains\Analysis\Agents\AnalystAgent;
use RefactorCircus\Dromedary\Domains\Analysis\Contracts\Analyst;
use RefactorCircus\Dromedary\Domains\Analysis\Listeners\StartAnalysis;
use RefactorCircus\Dromedary\Domains\Analysis\Services\AgentAnalyst;
use RefactorCircus\Dromedary\Domains\Conversation\Events\QuestionAskedActionEvent;
use RefactorCircus\Keystone\Support\ServiceProvider;

/**
 * The analyst agent, its tools and the job that runs one answer.
 */
class AnalysisServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(Analyst::class, AgentAnalyst::class);

        // Registered by name so Cortex lists the analyst and serves its
        // prompt overrides, whichever provider registers first. Off, the
        // analyst runs with the prompt it declares.
        $this->app->afterResolving(AgentRegistry::class, function (AgentRegistry $agents): void {
            if ($this->package()->flag('cortex.enabled', true) && ! $agents->has(AnalystAgent::NAME)) {
                $agents->register(AnalystAgent::NAME, AnalystAgent::class);
            }
        });
    }

    public function boot(): void
    {
        $this->app->make(Dispatcher::class)->listen(QuestionAskedActionEvent::class, StartAnalysis::class);
    }
}
