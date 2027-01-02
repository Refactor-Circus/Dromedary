<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Actions;

use RefactorCircus\Dromedary\Domains\Knowledge\Events\VerifiedQueryShowingActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\VerifiedQueryShowingFailedActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\VerifiedQueryShownActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\VerifiedQueryModel;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Show a verified query.
 */
final class ShowVerifiedQueryAction extends Action
{
    protected function handle(VerifiedQueryModel $query): VerifiedQueryModel
    {
        VerifiedQueryShowingActionEvent::dispatch($query);

        try {
            $result = $this->perform($query);
        } catch (Throwable $exception) {
            VerifiedQueryShowingFailedActionEvent::dispatch($exception, $query);

            throw $exception;
        }

        VerifiedQueryShownActionEvent::dispatch($query);

        return $result;
    }

    private function perform(VerifiedQueryModel $query): VerifiedQueryModel
    {
        return $query;
    }
}
