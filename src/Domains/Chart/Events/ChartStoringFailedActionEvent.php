<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Dromedary\Domains\Chart\Data\StoreChartData;
use RefactorCircus\Keen\Contracts\UnauditedActionEvent;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `StoreChartAction` threw after it announced `ChartStoringActionEvent`.
 * Carries what that event does, plus the exception, which still reaches the
 * caller.
 */
final class ChartStoringFailedActionEvent implements ActionFailedEvent, UnauditedActionEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public StoreChartData $data,
    ) {}
}
