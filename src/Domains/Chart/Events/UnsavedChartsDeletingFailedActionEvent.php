<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keen\Contracts\UnauditedActionEvent;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `DeleteUnsavedChartsAction` threw after it announced
 * `UnsavedChartsDeletingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class UnsavedChartsDeletingFailedActionEvent implements ActionFailedEvent, UnauditedActionEvent
{
    use DispatchesFailure;
    use SerializesModels;

    /**
     * @param  list<int>  $messages
     */
    public function __construct(
        public Throwable $exception,
        public array $messages,
    ) {}
}
