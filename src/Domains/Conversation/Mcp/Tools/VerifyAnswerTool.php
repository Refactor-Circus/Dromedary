<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Dromedary\Domains\Conversation\Mcp\Requests\VerifyAnswerMcpRequest;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\VerifiedQueryResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Mark an answer correct: its question and the query of its last successful query become a verified query the analyst learns from.')]
final class VerifyAnswerTool extends Tool
{
    public function handle(VerifyAnswerMcpRequest $request): Response|ResponseFactory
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
        return VerifiedQueryResource::structuredSchema($schema);
    }
}
