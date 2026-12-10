<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Dromedary\Domains\Conversation\Data\ListConversationsData;
use RefactorCircus\Dromedary\Domains\Conversation\Mcp\Requests\ListConversationsMcpRequest;
use RefactorCircus\Dromedary\Domains\Conversation\Resources\ConversationResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('List your conversations, most recently active first. Cursor paginated.')]
final class ListConversationsTool extends Tool
{
    public function handle(ListConversationsMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'source' => $schema->string()->description('Only conversations about this source.'),
        ] + ListConversationsData::pagination()->schema($schema);
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ConversationResource::collectionSchema($schema, ListConversationsData::pagination());
    }
}
