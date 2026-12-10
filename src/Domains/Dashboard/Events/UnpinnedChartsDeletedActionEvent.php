<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keen\Contracts\UnauditedActionEvent;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;

final class UnpinnedChartsDeletedActionEvent implements ActionFinishedEvent, UnauditedActionEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public int $deleted,
    ) {}
}
