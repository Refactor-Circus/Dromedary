<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Dromedary\Domains\Conversation\Mcp\Requests\AskQuestionMcpRequest;
use RefactorCircus\Dromedary\Domains\Conversation\Resources\MessageResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Ask a question in plain English about a data source. Answers at once with a pending answer: poll show-answer-tool with its id until status is answered, failed or cancelled.')]
final class AskQuestionTool extends Tool
{
    public function handle(AskQuestionMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'source' => $schema->string()->description('The source key, as list-sources-tool gives it.')->required(),
            'question' => $schema->string()->description('The question, in plain English. Up to 4000 characters.')->required(),
            'conversation' => $schema->string()->description('The id of a conversation of yours about the same source to continue; a new one is started without it.'),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return MessageResource::structuredSchema($schema);
    }
}
