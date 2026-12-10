<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Support;

use RefactorCircus\Dromedary\Domains\Dashboard\Models\ChartModel;

/**
 * A chart with the rows its query returns now, or why it could not run.
 */
final readonly class RenderedChart
{
    /**
     * @param  list<string>  $columns
     * @param  list<array<string, mixed>>  $rows
     */
    public function __construct(
        public ChartModel $chart,
        public array $columns = [],
        public array $rows = [],
        public bool $truncated = false,
        public ?string $error = null,
    ) {}
}
