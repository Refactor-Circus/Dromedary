<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keen\Contracts\UnauditedActionEvent;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

final class UnsavedChartsDeletingActionEvent implements ActionStartingEvent, UnauditedActionEvent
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
