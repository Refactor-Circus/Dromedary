<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Dromedary\Domains\Conversation\Mcp\Requests\ShowConversationMcpRequest;
use RefactorCircus\Dromedary\Domains\Conversation\Resources\ConversationResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Show a conversation with its questions and answers, each answer with its steps and charts.')]
final class ShowConversationTool extends Tool
{
    public function handle(ShowConversationMcpRequest $request): Response|ResponseFactory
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
        return ConversationResource::structuredSchema($schema);
    }
}
