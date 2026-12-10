<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Requests\CreateVerifiedQueryMcpRequest;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\VerifiedQueryResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Save a question with the query known to answer it correctly, for the analyst to learn from.')]
final class CreateVerifiedQueryTool extends Tool
{
    public function handle(CreateVerifiedQueryMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'source' => $schema->string()->description('The source key, as list-sources-tool gives it.')->required(),
            'question' => $schema->string()->required(),
            'query' => $schema->string()->description('A single SELECT the source allows.')->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return VerifiedQueryResource::structuredSchema($schema);
    }
}
