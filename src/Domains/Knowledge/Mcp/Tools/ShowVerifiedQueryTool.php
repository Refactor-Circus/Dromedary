<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Requests\ShowVerifiedQueryMcpRequest;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\VerifiedQueryResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Show a verified query.')]
final class ShowVerifiedQueryTool extends Tool
{
    public function handle(ShowVerifiedQueryMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'verified_query' => $schema->string()->description('The verified query id.')->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return VerifiedQueryResource::structuredSchema($schema);
    }
}
