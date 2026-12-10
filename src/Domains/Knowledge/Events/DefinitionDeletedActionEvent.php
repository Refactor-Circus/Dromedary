<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\DefinitionModel;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;

final class DefinitionDeletedActionEvent implements ActionFinishedEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public DefinitionModel $definition,
    ) {}
}
