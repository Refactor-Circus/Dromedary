<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Dromedary\Domains\Dashboard\Mcp\Requests\ShowChartMcpRequest;
use RefactorCircus\Dromedary\Domains\Dashboard\Resources\ChartResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Show a chart: its Vega-Lite spec, its query and the rows that query returns now.')]
final class ShowChartTool extends Tool
{
    public function handle(ShowChartMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'chart' => $schema->string()->description('The chart id.')->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ChartResource::structuredSchema($schema);
    }
}
