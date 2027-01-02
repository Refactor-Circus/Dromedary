<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Dromedary\Domains\Conversation\Data\RecordStepData;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;
use RefactorCircus\Keen\Contracts\UnauditedActionEvent;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `RecordStepAction` threw after it announced `StepRecordingActionEvent`.
 * Carries what that event does, plus the exception, which still reaches the
 * caller.
 */
final class StepRecordingFailedActionEvent implements ActionFailedEvent, UnauditedActionEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public MessageModel $answer,
        public RecordStepData $data,
    ) {}
}
