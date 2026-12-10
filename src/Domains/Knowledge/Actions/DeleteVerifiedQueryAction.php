<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Actions;

use Illuminate\Support\Facades\DB;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\VerifiedQueryDeletedActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\VerifiedQueryDeletingActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\VerifiedQueryModel;
use RefactorCircus\Keystone\Actions\Action;

/**
 * Delete a verified query.
 */
final class DeleteVerifiedQueryAction extends Action
{
    protected function handle(VerifiedQueryModel $query): void
    {
        VerifiedQueryDeletingActionEvent::dispatch($query);

        DB::transaction(function () use ($query): void {
            $this->perform($query);
        });

        VerifiedQueryDeletedActionEvent::dispatch($query);
    }

    private function perform(VerifiedQueryModel $query): void
    {
        $query->delete();
    }
}
