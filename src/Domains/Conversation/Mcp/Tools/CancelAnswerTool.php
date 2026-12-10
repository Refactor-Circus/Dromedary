<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Dromedary\Domains\Conversation\Mcp\Requests\CancelAnswerMcpRequest;
use RefactorCircus\Dromedary\Domains\Conversation\Resources\MessageResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Cancel an answer that is pending or running; the analysis stops before its next step.')]
final class CancelAnswerTool extends Tool
{
    public function handle(CancelAnswerMcpRequest $request): Response|ResponseFactory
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
