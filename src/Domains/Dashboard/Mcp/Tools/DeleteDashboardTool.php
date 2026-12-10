<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Dromedary\Domains\Dashboard\Mcp\Requests\DeleteDashboardMcpRequest;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Delete a dashboard. Its charts stay with their answers.')]
final class DeleteDashboardTool extends Tool
{
    public function handle(DeleteDashboardMcpRequest $request): Response|ResponseFactory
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
        return ['deleted' => $schema->boolean()->required()];
    }
}
