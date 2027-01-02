<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Dromedary\Domains\Chart\Models\ChartModel;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `UnsaveChartAction` threw after it announced `ChartUnsavingActionEvent`.
 * Carries what that event does, plus the exception, which still reaches the
 * caller.
 */
final class ChartUnsavingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public ChartModel $chart,
    ) {}
}
