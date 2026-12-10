<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Dromedary\Domains\Source\Http\Resources\SourceResource;
use RefactorCircus\Dromedary\Domains\Source\Mcp\Requests\ShowSourceMcpRequest;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Show a data source: its query language and the tables, columns and keys it offers.')]
final class ShowSourceTool extends Tool
{
    public function handle(ShowSourceMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'source' => $schema->string()->description('The source key, as list-sources-tool gives it.')->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return SourceResource::structuredSchema($schema);
    }
}
