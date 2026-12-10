<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Services;

use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Config\Repository;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\ChartModel;
use RefactorCircus\Dromedary\Domains\Dashboard\Support\RenderedChart;
use RefactorCircus\Dromedary\Domains\Source\Services\QueryRunner;
use RefactorCircus\Dromedary\Domains\Source\Services\SourceRegistry;
use RefactorCircus\Dromedary\Exceptions\DromedaryException;

/**
 * Runs a chart's query again, through the same guard and read-only path as
 * every query, and keeps the rows for `dashboards.ttl` seconds. A chart whose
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

    public function for(ChartModel $chart): RenderedChart
    {
        $key = 'dromedary:chart:'.$chart->id.':'.$chart->updated_at->getTimestamp();

        /** @var array{columns: list<string>, rows: list<array<string, mixed>>, truncated: bool}|null $cached */
        $cached = $this->cache->get($key);

        if ($cached === null) {
            try {
                $result = $this->runner->run($this->sources->find($chart->source), $chart->query);
            } catch (DromedaryException $exception) {
                return new RenderedChart($chart, error: $exception->getMessage());
            }

            $cached = ['columns' => $result->columns, 'rows' => $result->rows, 'truncated' => $result->truncated];

            $this->cache->put($key, $cached, $this->ttl());
        }

        return new RenderedChart($chart, $cached['columns'], $cached['rows'], $cached['truncated']);
    }

    private function ttl(): int
    {
        $ttl = $this->config->get('dromedary.dashboards.ttl');

        return is_numeric($ttl) && (int) $ttl > 0 ? (int) $ttl : 300;
    }
}
