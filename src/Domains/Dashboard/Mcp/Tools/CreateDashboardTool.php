<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Dromedary\Domains\Dashboard\Mcp\Requests\CreateDashboardMcpRequest;
use RefactorCircus\Dromedary\Domains\Dashboard\Resources\DashboardResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Create a dashboard for one source.')]
final class CreateDashboardTool extends Tool
{
    public function handle(CreateDashboardMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'source' => $schema->string()->description('The source key.')->required(),
            'name' => $schema->string()->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return DashboardResource::structuredSchema($schema);
    }
}
