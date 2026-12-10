<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Actions;

use Illuminate\Support\Facades\DB;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;
use RefactorCircus\Dromedary\Domains\Dashboard\Data\StoreChartData;
use RefactorCircus\Dromedary\Domains\Dashboard\Events\ChartStoredActionEvent;
use RefactorCircus\Dromedary\Domains\Dashboard\Events\ChartStoringActionEvent;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\ChartModel;
use RefactorCircus\Keystone\Actions\Action;

/**
 * Keep a chart the analyst rendered, with the query that produces its data.
 */
final class StoreChartAction extends Action
{
    protected function handle(StoreChartData $data, ?MessageModel $answer = null): ChartModel
    {
        ChartStoringActionEvent::dispatch($data);

        $result = DB::transaction(fn (): ChartModel => $this->perform($data, $answer));

        ChartStoredActionEvent::dispatch($result);

        return $result;
    }

    private function perform(StoreChartData $data, ?MessageModel $answer = null): ChartModel
    {
        return ChartModel::query()->create([
            'message_id' => $answer?->id,
            'source' => $data->source,
            'title' => $data->title,
            'spec' => $data->spec,
            'query' => $data->query,
        ]);
    }
}
