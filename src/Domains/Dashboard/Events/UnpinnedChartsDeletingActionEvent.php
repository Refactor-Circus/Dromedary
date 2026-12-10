<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;
use RefactorCircus\Keystone\Contracts\UnauditedActionEvent;

final class UnpinnedChartsDeletingActionEvent implements ActionStartingEvent, UnauditedActionEvent
{
    use Dispatchable;
    use SerializesModels;

    /**
     * @param  list<int>  $messages
     */
    public function __construct(
        public array $messages,
    ) {}
}
