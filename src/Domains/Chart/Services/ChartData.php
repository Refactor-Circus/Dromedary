<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Services;

use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Config\Repository;
use RefactorCircus\Dromedary\Domains\Chart\Models\ChartModel;
use RefactorCircus\Dromedary\Domains\Chart\Support\RenderedChart;
use RefactorCircus\Dromedary\Domains\Source\Services\QueryRunner;
use RefactorCircus\Dromedary\Domains\Source\Services\SourceRegistry;
use RefactorCircus\Dromedary\Domains\Source\Support\TimeRange;
use RefactorCircus\Dromedary\Exceptions\DromedaryException;

/**
 * Runs a chart's query again, through the same guard and read-only path as
 * every query, cached per chart and period for `charts.ttl`. A chart whose
 * query no longer runs keeps its spec and says why.
 */
final class ChartData
{
    public function __construct(
        private readonly SourceRegistry $sources,
        private readonly QueryRunner $runner,
        private readonly Cache $cache,
        private readonly Repository $config,
    ) {}

    /**
     * @param  TimeRange|null  $window  The period to show; the chart's own by default. Ignored by a chart whose query takes none.
     * @param  bool  $fresh  Run the query now, whatever is cached.
     */
    public function for(ChartModel $chart, ?TimeRange $window = null, bool $fresh = false): RenderedChart
    {
        $window = $chart->range === null ? null : ($window ?? TimeRange::preset(TimeRange::known($chart->range) ? $chart->range : TimeRange::DEFAULT));

        $key = 'dromedary:chart:'.$chart->id.':'.$chart->updated_at->getTimestamp().':'.($window?->key() ?? '-');
        $cached = $fresh ? null : $this->cache->get($key);

        if (! is_array($cached)) {
            try {
                $result = $this->runner->run($this->sources->find($chart->source), $chart->query, range: $window);
            } catch (DromedaryException $exception) {
                return new RenderedChart($chart, error: $exception->getMessage(), window: $window);
            }

            $cached = ['columns' => $result->columns, 'rows' => $result->rows, 'truncated' => $result->truncated];

            $this->cache->put($key, $cached, $this->ttl());
        }

        /** @var array{columns: list<string>, rows: list<array<string, mixed>>, truncated: bool} $cached */
        return new RenderedChart($chart, $cached['columns'], $cached['rows'], $cached['truncated'], window: $window);
    }

    private function ttl(): int
    {
        $ttl = $this->config->get('dromedary.charts.ttl');

        return is_numeric($ttl) && (int) $ttl > 0 ? (int) $ttl : 300;
    }
}
