<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Dromedary\Domains\Chart\Data\StoreChartData;
use RefactorCircus\Keen\Contracts\UnauditedActionEvent;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

final class ChartStoringActionEvent implements ActionStartingEvent, UnauditedActionEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public StoreChartData $data,
    ) {}
}
