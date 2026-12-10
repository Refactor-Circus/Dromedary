<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Actions;

use RefactorCircus\Dromedary\Domains\Chart\Data\ShowChartData;
use RefactorCircus\Dromedary\Domains\Chart\Events\ChartShowingActionEvent;
use RefactorCircus\Dromedary\Domains\Chart\Events\ChartShownActionEvent;
use RefactorCircus\Dromedary\Domains\Chart\Models\ChartModel;
use RefactorCircus\Dromedary\Domains\Chart\Services\ChartData;
use RefactorCircus\Dromedary\Domains\Chart\Support\RenderedChart;
use RefactorCircus\Keystone\Actions\Action;

/**
 * A chart with the rows its query returns now, for the period asked for.
 */
final class ShowChartAction extends Action
{
    public function __construct(
        private readonly ChartData $data,
    ) {}

    protected function handle(ChartModel $chart, ShowChartData $data = new ShowChartData): RenderedChart
    {
        ChartShowingActionEvent::dispatch($chart);

        $result = $this->perform($chart, $data);

        ChartShownActionEvent::dispatch($chart);

        return $result;
    }

    private function perform(ChartModel $chart, ShowChartData $data): RenderedChart
    {
        return $this->data->for($chart, $data->window(), $data->fresh);
    }
}
