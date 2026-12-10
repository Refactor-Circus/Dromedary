<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\DashboardModel;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;

final class DashboardCreatedActionEvent implements ActionFinishedEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public DashboardModel $dashboard,
    ) {}
}
