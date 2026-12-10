<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Requests\CreateDefinitionMcpRequest;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\DefinitionResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Teach the analyst what the business means by a term, optionally with the query that implements it.')]
final class CreateDefinitionTool extends Tool
{
    public function handle(CreateDefinitionMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'source' => $schema->string()->description('The source key, as list-sources-tool gives it.')->required(),
            'term' => $schema->string()->description('The term, such as Active customer.')->required(),
            'meaning' => $schema->string()->description('What it means here, in a sentence or two.')->required(),
            'query' => $schema->string()->description('A SELECT, or a condition, that implements it. Must be a read the source allows.'),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return DefinitionResource::structuredSchema($schema);
    }
}
