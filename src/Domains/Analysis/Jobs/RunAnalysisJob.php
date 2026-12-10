<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Analysis\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use RefactorCircus\Dromedary\Domains\Analysis\Contracts\Analyst;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;

/**
 * One answer's analysis. Tried once: a failure is stored on the answer, and
 * running it again would spend the provider's tokens on the same question.
 */
final class RunAnalysisJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 1;

    public int $timeout = 600;

    public function __construct(public readonly int $answerId) {}

    public function handle(Analyst $analyst): void
    {
        $answer = MessageModel::query()->find($this->answerId);

        if ($answer !== null) {
            $analyst->answer($answer);
        }
    }
}
