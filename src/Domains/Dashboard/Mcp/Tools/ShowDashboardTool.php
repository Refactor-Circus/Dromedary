<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Dromedary\Domains\Dashboard\Mcp\Requests\ShowDashboardMcpRequest;
use RefactorCircus\Dromedary\Domains\Dashboard\Resources\DashboardResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Show a dashboard with its pinned charts, in order. Show a chart for its rows.')]
final class ShowDashboardTool extends Tool
{
    public function handle(ShowDashboardMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'dashboard' => $schema->string()->description('The dashboard id.')->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return DashboardResource::structuredSchema($schema);
    }
}
