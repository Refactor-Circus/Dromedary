<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Actions;

use Illuminate\Support\Facades\DB;
use RefactorCircus\Dromedary\Domains\Dashboard\Events\UnpinnedChartsDeletedActionEvent;
use RefactorCircus\Dromedary\Domains\Dashboard\Events\UnpinnedChartsDeletingActionEvent;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\ChartModel;
use RefactorCircus\Keystone\Actions\Action;

/**
 * Release the charts of messages about to be deleted: those on no dashboard are deleted, pinned ones stay without their answer.
 */
final class DeleteUnpinnedChartsAction extends Action
{
    /**
     * @param  list<int>  $messages  Message ids.
     */
    protected function handle(array $messages): int
    {
        UnpinnedChartsDeletingActionEvent::dispatch($messages);

        $result = DB::transaction(fn (): int => $this->perform($messages));

        UnpinnedChartsDeletedActionEvent::dispatch($result);

        return $result;
    }

    /**
     * @param  list<int>  $messages  Message ids.
     */
    private function perform(array $messages): int
    {
        if ($messages === []) {
            return 0;
        }

        $deleted = 0;

        foreach (ChartModel::query()->whereIn('message_id', $messages)->get() as $chart) {
            if ($chart->dashboards()->exists()) {
                // Pinned: it stays on its dashboards without its answer.
                $chart->message_id = null;
                $chart->save();

                continue;
            }

            $chart->delete();
            $deleted++;
        }

        return $deleted;
    }
}
