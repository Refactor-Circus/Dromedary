<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Dromedary\Domains\Dashboard\Mcp\Requests\UpdateDashboardMcpRequest;
use RefactorCircus\Dromedary\Domains\Dashboard\Resources\DashboardResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Rename a dashboard.')]
final class UpdateDashboardTool extends Tool
{
    public function handle(UpdateDashboardMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'dashboard' => $schema->string()->description('The dashboard id.')->required(),
            'name' => $schema->string()->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return DashboardResource::structuredSchema($schema);
    }
}
