<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Dromedary\Domains\Source\Http\Resources\SourceResource;
use RefactorCircus\Dromedary\Domains\Source\Mcp\Requests\ListSourcesMcpRequest;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('List the data sources you may ask questions about.')]
final class ListSourcesTool extends Tool
{
    public function handle(ListSourcesMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ['data' => $schema->array()->items($schema->object(SourceResource::schema($schema)))->required()];
    }
}
