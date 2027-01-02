<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Actions;

use Illuminate\Support\Facades\DB;
use RefactorCircus\Dromedary\Domains\Chart\Data\StoreChartData;
use RefactorCircus\Dromedary\Domains\Chart\Events\ChartStoredActionEvent;
use RefactorCircus\Dromedary\Domains\Chart\Events\ChartStoringActionEvent;
use RefactorCircus\Dromedary\Domains\Chart\Events\ChartStoringFailedActionEvent;
use RefactorCircus\Dromedary\Domains\Chart\Models\ChartModel;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Keep a chart the analyst rendered, with the query that produces its data.
 */
final class StoreChartAction extends Action
{
    protected function handle(StoreChartData $data, ?MessageModel $answer = null): ChartModel
    {
        ChartStoringActionEvent::dispatch($data);

        try {
            $result = DB::transaction(fn (): ChartModel => $this->perform($data, $answer));
        } catch (Throwable $exception) {
            ChartStoringFailedActionEvent::dispatch($exception, $data);

            throw $exception;
        }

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
            'range' => $data->range,
        ]);
    }
}
