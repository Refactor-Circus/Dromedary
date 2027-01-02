<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\CreateVerifiedQueryData;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `CreateVerifiedQueryAction` threw after it announced
 * `VerifiedQueryCreatingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class VerifiedQueryCreatingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public Source $source,
        public CreateVerifiedQueryData $data,
    ) {}
}
