<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Analysis\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Ai\Tools\Request;
use RefactorCircus\Dromedary\Domains\Analysis\Support\RunState;
use RefactorCircus\Dromedary\Domains\Analysis\Support\ToolOutcome;
use RefactorCircus\Dromedary\Domains\Chart\Actions\StoreChartAction;
use RefactorCircus\Dromedary\Domains\Chart\Data\StoreChartData;
use RefactorCircus\Dromedary\Domains\Chart\Models\ChartModel;
use RefactorCircus\Dromedary\Domains\Chart\Support\ChartSpec;
use RefactorCircus\Dromedary\Domains\Source\Services\QueryRunner;
use RefactorCircus\Dromedary\Domains\Source\Support\TimeRange;

final class RenderChartTool extends AnalystTool
{
    public function __construct(
        private readonly QueryRunner $runner,
        private readonly StoreChartAction $store,
        ?RunState $run = null,
    ) {
        parent::__construct($run);
    }

    public function name(): string
    {
        return 'render-chart';
    }

    public function description(): string
    {
        return 'Show the person a chart. Give the query that produces its data and a Vega-Lite spec (mark and encoding only; '
            .'marks: '.implode(', ', ChartSpec::MARKS).'). The spec names the result columns as fields and carries no data of its own.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description('A short title for the chart.')->required(),
            'query' => $schema->string()->description('The query whose result is the chart\'s data.')->required(),
            'range' => $schema->string()->enum(TimeRange::PRESETS)->description('The period the chart shows by default, for a query that uses the from and to parameters.'),
            'spec' => $schema->string()->description('The Vega-Lite spec as a JSON object, without data.')->required(),
        ];
    }

    protected function input(Request $request): string
    {
        return $request->string('title')->toString();
    }

    protected function call(RunState $run, Request $request): ToolOutcome
    {
        $title = trim($request->string('title')->toString());
        $statement = $request->string('query')->toString();
        $spec = $request['spec'] ?? null;
        $spec = is_string($spec) ? json_decode($spec, true) : $spec;

        if ($title === '') {
            throw ValidationException::withMessages(['title' => 'The chart needs a title.']);
        }

        if (! is_array($spec)) {
            throw ValidationException::withMessages(['spec' => 'The chart spec must be a JSON object.']);
        }

        $spec = ChartSpec::validate($spec);
        $range = $this->range($request);
        $result = $this->runner->run($run->source, $statement, range: $range);

        if ($result->multiValued !== []) {
            throw ValidationException::withMessages(['query' => 'A chart needs one value in each cell, and these columns hold several: '.implode(', ', $result->multiValued).'. Give each value its own row with MV_EXPAND, or reduce it with MV_COUNT or MV_FIRST.']);
        }

        /** @var ChartModel $chart */
        $chart = $this->store->execute(new StoreChartData($run->source->key, mb_substr($title, 0, 255), $spec, $statement, $this->runner->ranged($run->source, $statement) ? $range?->preset : null), $run->answer);

        return new ToolOutcome($this->json(['chart' => $chart->uuid, 'rows' => $result->rowCount, 'columns' => $result->columns, 'range' => $chart->range]), $result->rowCount);
    }
}
