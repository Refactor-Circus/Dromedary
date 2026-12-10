<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Analysis\Contracts;

use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;

/**
 * Answers one pending answer: runs the analysis and settles it as answered,
 * failed or cancelled. It never throws; a failure is the answer's.
 */
interface Analyst
{
    public function answer(MessageModel $answer): void;
}
