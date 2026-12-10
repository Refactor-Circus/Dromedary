<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Actions;

use RefactorCircus\Dromedary\Domains\Dashboard\Events\ChartShowingActionEvent;
use RefactorCircus\Dromedary\Domains\Dashboard\Events\ChartShownActionEvent;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\ChartModel;
use RefactorCircus\Dromedary\Domains\Dashboard\Services\ChartData;
use RefactorCircus\Dromedary\Domains\Dashboard\Support\RenderedChart;
use RefactorCircus\Keystone\Actions\Action;

/**
 * A chart with the rows its query returns now.
 */
final class ShowChartAction extends Action
{
    public function __construct(
        private readonly ChartData $data,
    ) {}

    protected function handle(ChartModel $chart): RenderedChart
    {
        ChartShowingActionEvent::dispatch($chart);

        $result = $this->perform($chart);

        ChartShownActionEvent::dispatch($chart);

        return $result;
    }

    private function perform(ChartModel $chart): RenderedChart
    {
        return $this->data->for($chart);
    }
}
