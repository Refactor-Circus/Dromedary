<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `ShowSourceAction` threw after it announced `SourceShowingActionEvent`.
 * Carries what that event does, plus the exception, which still reaches the
 * caller.
 */
final class SourceShowingFailedActionEvent implements ActionFailedEvent, ReadActionEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public Source $source,
    ) {}
}
