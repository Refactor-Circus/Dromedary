<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Dromedary\Domains\Conversation\Mcp\Requests\ShowAnswerMcpRequest;
use RefactorCircus\Dromedary\Domains\Conversation\Resources\MessageResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Show an answer: its status, the written analysis once answered, the steps the analyst took (with their query) and the charts it rendered.')]
final class ShowAnswerTool extends Tool
{
    public function handle(ShowAnswerMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'answer' => $schema->string()->description('The answer id.')->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return MessageResource::structuredSchema($schema);
    }
}
