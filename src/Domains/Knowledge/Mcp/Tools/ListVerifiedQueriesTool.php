<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\ListVerifiedQueriesData;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Requests\ListVerifiedQueriesMcpRequest;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\VerifiedQueryResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('List the verified queries of a source. Cursor paginated.')]
final class ListVerifiedQueriesTool extends Tool
{
    public function handle(ListVerifiedQueriesMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'source' => $schema->string()->description('The source key, as list-sources-tool gives it.')->required(),
        ] + ListVerifiedQueriesData::pagination()->schema($schema);
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return VerifiedQueryResource::collectionSchema($schema, ListVerifiedQueriesData::pagination());
    }
}
