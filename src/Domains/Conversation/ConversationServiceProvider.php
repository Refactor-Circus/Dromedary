<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation;

use RefactorCircus\Dromedary\Domains\Conversation\Console\Commands\PruneCommand;
use RefactorCircus\Keystone\Support\ServiceProvider;

/**
 * Conversations, questions and answers.
 */
class ConversationServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        $this->loadApiRoutesFrom(__DIR__.'/routes.php');

        if ($this->app->runningInConsole()) {
            $this->commands([PruneCommand::class]);
        }
    }
}
