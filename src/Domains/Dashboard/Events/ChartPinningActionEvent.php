<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Dromedary\Domains\Dashboard\Data\PinChartData;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\DashboardModel;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

final class ChartPinningActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public DashboardModel $dashboard,
        public PinChartData $data,
    ) {}
}
