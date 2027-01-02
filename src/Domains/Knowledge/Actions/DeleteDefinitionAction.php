<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Actions;

use Illuminate\Support\Facades\DB;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\DefinitionDeletedActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\DefinitionDeletingActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\DefinitionDeletingFailedActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\DefinitionModel;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Delete a definition.
 */
final class DeleteDefinitionAction extends Action
{
    protected function handle(DefinitionModel $definition): void
    {
        DefinitionDeletingActionEvent::dispatch($definition);

        try {
            DB::transaction(function () use ($definition): void {
                $this->perform($definition);
            });
        } catch (Throwable $exception) {
            DefinitionDeletingFailedActionEvent::dispatch($exception, $definition);

            throw $exception;
        }

        DefinitionDeletedActionEvent::dispatch($definition);
    }

    private function perform(DefinitionModel $definition): void
    {
        $definition->delete();
    }
}
