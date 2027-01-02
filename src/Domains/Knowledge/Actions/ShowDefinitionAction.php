<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Actions;

use RefactorCircus\Dromedary\Domains\Knowledge\Events\DefinitionShowingActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\DefinitionShowingFailedActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\DefinitionShownActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\DefinitionModel;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Show a definition.
 */
final class ShowDefinitionAction extends Action
{
    protected function handle(DefinitionModel $definition): DefinitionModel
    {
        DefinitionShowingActionEvent::dispatch($definition);

        try {
            $result = $this->perform($definition);
        } catch (Throwable $exception) {
            DefinitionShowingFailedActionEvent::dispatch($exception, $definition);

            throw $exception;
        }

        DefinitionShownActionEvent::dispatch($definition);

        return $result;
    }

    private function perform(DefinitionModel $definition): DefinitionModel
    {
        return $definition;
    }
}
