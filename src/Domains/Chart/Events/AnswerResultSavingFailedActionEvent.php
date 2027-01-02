<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `SaveAnswerResultAction` threw after it announced
 * `AnswerResultSavingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class AnswerResultSavingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public MessageModel $answer,
    ) {}
}
