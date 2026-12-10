<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

final class AnswerCancellingActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public MessageModel $answer,
    ) {}
}
