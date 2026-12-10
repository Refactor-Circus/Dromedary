<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Enums;

/**
 * Where an answer (an assistant message) stands.
 */
enum AnswerStatus: string
{
    case Pending = 'pending';
    case Running = 'running';
    case Answered = 'answered';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    /**
     * Whether the analysis is over, however it ended.
     */
    public function settled(): bool
    {
        return in_array($this, [self::Answered, self::Failed, self::Cancelled], true);
    }
}
