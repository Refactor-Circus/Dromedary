<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Support;

use RefactorCircus\Dromedary\Domains\Chart\Models\ChartModel;
use RefactorCircus\Dromedary\Domains\Source\Support\TimeRange;

/**
 * A chart with the rows its query returns now, or why it could not run.
 */
final readonly class RenderedChart
{
    /**
     * @param  list<string>  $columns
     * @param  list<array<string, mixed>>  $rows
     * @param  TimeRange|null  $window  The period the rows are for, when the chart's query takes one.
     */
    public function __construct(
        public ChartModel $chart,
        public array $columns = [],
        public array $rows = [],
        public bool $truncated = false,
        public ?string $error = null,
        public ?TimeRange $window = null,
    ) {}
}
