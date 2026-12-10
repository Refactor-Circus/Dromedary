<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Dromedary\Domains\Conversation\Data\AskQuestionData;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

final class QuestionAskingActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public AskQuestionData $data,
    ) {}
}
