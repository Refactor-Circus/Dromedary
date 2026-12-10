<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Analysis\Listeners;

use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Config\Repository;
use RefactorCircus\Dromedary\Domains\Analysis\Jobs\RunAnalysisJob;
use RefactorCircus\Dromedary\Domains\Conversation\Events\QuestionAskedActionEvent;

/**
 * Starts the analysis of a question once asking it has committed: on the
 * queue (`dromedary.queue`), or at once while `dromedary.queue.sync` is on.
 */
final class StartAnalysis
{
    public function __construct(
        private readonly Dispatcher $bus,
        private readonly Repository $config,
    ) {}

    public function handle(QuestionAskedActionEvent $event): void
    {
        $job = new RunAnalysisJob($event->answer->id);

        if ($this->config->get('dromedary.queue.sync') === true) {
            $this->bus->dispatchSync($job);

            return;
        }

        $connection = $this->config->get('dromedary.queue.connection');
        $queue = $this->config->get('dromedary.queue.name');

        if (is_string($connection) && $connection !== '') {
            $job->onConnection($connection);
        }

        if (is_string($queue) && $queue !== '') {
            $job->onQueue($queue);
        }

        $this->bus->dispatch($job);
    }
}
