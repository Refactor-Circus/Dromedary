<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\ListTableNotesData;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Requests\ListTableNotesMcpRequest;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\TableNoteResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('List the table notes of a source. Cursor paginated.')]
final class ListTableNotesTool extends Tool
{
    public function handle(ListTableNotesMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'source' => $schema->string()->description('The source key, as list-sources-tool gives it.')->required(),
        ] + ListTableNotesData::pagination()->schema($schema);
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return TableNoteResource::collectionSchema($schema, ListTableNotesData::pagination());
    }
}
