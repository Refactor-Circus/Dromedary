<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Requests\ShowDefinitionMcpRequest;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\DefinitionResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Show a definition.')]
final class ShowDefinitionTool extends Tool
{
    public function handle(ShowDefinitionMcpRequest $request): Response|ResponseFactory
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
        return DefinitionResource::structuredSchema($schema);
    }
}
