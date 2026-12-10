<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Dromedary\Domains\Chart\Mcp\Requests\ShowChartMcpRequest;
use RefactorCircus\Dromedary\Domains\Chart\Resources\ChartResource;
use RefactorCircus\Dromedary\Domains\Source\Support\TimeRange;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Show a chart: its Vega-Lite spec, its query and the rows that query returns now. A chart with a time range can be shown for another period.')]
final class ShowChartTool extends Tool
{
    public function handle(ShowChartMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'chart' => $schema->string()->description('The chart id.')->required(),
            'range' => $schema->string()->enum(TimeRange::PRESETS)->description('The period to show, for a chart with a time range. Its own by default.'),
            'from' => $schema->string()->description('The first day of the period (YYYY-MM-DD), with `to`, instead of `range`.'),
            'to' => $schema->string()->description('The last day of the period (YYYY-MM-DD), included.'),
            'fresh' => $schema->boolean()->description('Run the query now instead of answering from the cache.'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function outputSchema(JsonSchema $schema): array
    {
        return ChartResource::structuredSchema($schema);
    }
}
