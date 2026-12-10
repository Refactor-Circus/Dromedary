<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Requests\UpdateVerifiedQueryMcpRequest;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\VerifiedQueryResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Change a verified query; only the fields given change.')]
final class UpdateVerifiedQueryTool extends Tool
{
    public function handle(UpdateVerifiedQueryMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'verified_query' => $schema->string()->description('The verified query id.')->required(),
            'question' => $schema->string(),
            'query' => $schema->string(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return VerifiedQueryResource::structuredSchema($schema);
    }
}
