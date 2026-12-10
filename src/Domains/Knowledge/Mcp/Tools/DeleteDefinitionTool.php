<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Requests\DeleteDefinitionMcpRequest;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Delete a definition.')]
final class DeleteDefinitionTool extends Tool
{
    public function handle(DeleteDefinitionMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'definition' => $schema->string()->description('The definition id.')->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ['deleted' => $schema->boolean()->required()];
    }
}
