<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Actions;

use RefactorCircus\Dromedary\Domains\Knowledge\Events\VerifiedQueryShowingActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\VerifiedQueryShownActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\VerifiedQueryModel;
use RefactorCircus\Keystone\Actions\Action;

/**
 * Show a verified query.
 */
final class ShowVerifiedQueryAction extends Action
{
    protected function handle(VerifiedQueryModel $query): VerifiedQueryModel
    {
        VerifiedQueryShowingActionEvent::dispatch($query);

        $result = $this->perform($query);

        VerifiedQueryShownActionEvent::dispatch($query);

        return $result;
    }

    private function perform(VerifiedQueryModel $query): VerifiedQueryModel
    {
        return $query;
    }
}
