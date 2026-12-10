<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Dromedary\Domains\Conversation\Mcp\Requests\DeleteConversationMcpRequest;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Delete a conversation with its messages and steps. Charts pinned to a dashboard are kept.')]
final class DeleteConversationTool extends Tool
{
    public function handle(DeleteConversationMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'conversation' => $schema->string()->description('The conversation id.')->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ['deleted' => $schema->boolean()->required()];
    }
}
