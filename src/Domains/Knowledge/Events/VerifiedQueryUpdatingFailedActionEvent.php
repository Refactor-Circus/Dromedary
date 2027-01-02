<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\UpdateVerifiedQueryData;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\VerifiedQueryModel;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `UpdateVerifiedQueryAction` threw after it announced
 * `VerifiedQueryUpdatingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class VerifiedQueryUpdatingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public VerifiedQueryModel $query,
        public UpdateVerifiedQueryData $data,
    ) {}
}
