<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Requests\UpdateDefinitionMcpRequest;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\DefinitionResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Change a definition; only the fields given change.')]
final class UpdateDefinitionTool extends Tool
{
    public function handle(UpdateDefinitionMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'definition' => $schema->string()->description('The definition id.')->required(),
            'term' => $schema->string(),
            'meaning' => $schema->string(),
            'query' => $schema->string()->nullable()->description('Null removes the query.'),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return DefinitionResource::structuredSchema($schema);
    }
}
