<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `ListSourcesAction` threw after it announced `SourcesListingActionEvent`.
 * Carries what that event does, plus the exception, which still reaches the
 * caller.
 */
final class SourcesListingFailedActionEvent implements ActionFailedEvent, ReadActionEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
    ) {}
}
