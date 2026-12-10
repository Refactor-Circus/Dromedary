<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Dromedary\Domains\Dashboard\Mcp\Requests\PinChartMcpRequest;
use RefactorCircus\Dromedary\Domains\Dashboard\Resources\DashboardResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Pin a chart to a dashboard of the same source, after the charts already there.')]
final class PinChartTool extends Tool
{
    public function handle(PinChartMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'dashboard' => $schema->string()->description('The dashboard id.')->required(),
            'chart' => $schema->string()->description('The chart id.')->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return DashboardResource::structuredSchema($schema);
    }
}
