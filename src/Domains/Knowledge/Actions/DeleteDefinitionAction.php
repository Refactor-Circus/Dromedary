<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Actions;

use Illuminate\Support\Facades\DB;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\DefinitionDeletedActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\DefinitionDeletingActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\DefinitionModel;
use RefactorCircus\Keystone\Actions\Action;

/**
 * Delete a definition.
 */
final class DeleteDefinitionAction extends Action
{
    protected function handle(DefinitionModel $definition): void
    {
        DefinitionDeletingActionEvent::dispatch($definition);

        DB::transaction(function () use ($definition): void {
            $this->perform($definition);
        });

        DefinitionDeletedActionEvent::dispatch($definition);
    }

    private function perform(DefinitionModel $definition): void
    {
        $definition->delete();
    }
}
