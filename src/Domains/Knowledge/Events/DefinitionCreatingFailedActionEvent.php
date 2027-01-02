<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\CreateDefinitionData;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `CreateDefinitionAction` threw after it announced
 * `DefinitionCreatingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class DefinitionCreatingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public Source $source,
        public CreateDefinitionData $data,
    ) {}
}
