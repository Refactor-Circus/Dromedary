<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Actions;

use RefactorCircus\Dromedary\Domains\Knowledge\Events\DefinitionShowingActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\DefinitionShownActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\DefinitionModel;
use RefactorCircus\Keystone\Actions\Action;

/**
 * Show a definition.
 */
final class ShowDefinitionAction extends Action
{
    protected function handle(DefinitionModel $definition): DefinitionModel
    {
        DefinitionShowingActionEvent::dispatch($definition);

        $result = $this->perform($definition);

        DefinitionShownActionEvent::dispatch($definition);

        return $result;
    }

    private function perform(DefinitionModel $definition): DefinitionModel
    {
        return $definition;
    }
}
