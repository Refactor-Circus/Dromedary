<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Analysis\Support;

use Carbon\CarbonImmutable;
use RefactorCircus\Dromedary\Domains\Conversation\Enums\AnswerStatus;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;

/**
 * One analysis in progress: the source it may read, the answer it writes to,
 * and the limits it runs under. Every tool asks `begin()` before it works,
 * so a cancelled answer, a spent step budget or a passed deadline stops the
 * run at the next tool call.
 */
final class RunState
{
    public private(set) int $steps = 0;

    /**
     * Why the run was stopped, once it was.
     */
    public private(set) ?string $stopped = null;

    public private(set) bool $cancelled = false;

    public function __construct(
        public readonly Source $source,
        public readonly MessageModel $answer,
        public readonly int $maxSteps,
        public readonly CarbonImmutable $deadline,
    ) {}

    /**
     * Count a tool call in, or say why it may not run.
     */
    public function begin(): ?string
    {
        if ($this->stopped !== null) {
            return $this->stopped;
        }

        $status = MessageModel::query()->whereKey($this->answer->getKey())->value('status');
        $status = $status instanceof AnswerStatus ? $status : AnswerStatus::tryFrom(is_string($status) ? $status : '');

        if ($status === AnswerStatus::Cancelled) {
            $this->cancelled = true;

            return $this->stopped = 'The analysis was cancelled. Stop now.';
        }

        if ($this->steps >= $this->maxSteps) {
            return $this->stopped = "The analysis used all {$this->maxSteps} of its steps without reaching an answer.";
        }

        if (CarbonImmutable::now()->greaterThan($this->deadline)) {
            return $this->stopped = 'The analysis ran out of time before reaching an answer.';
        }

        $this->steps++;

        return null;
    }
}
