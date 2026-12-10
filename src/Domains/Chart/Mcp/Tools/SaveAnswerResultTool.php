<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Dromedary\Domains\Chart\Mcp\Requests\SaveAnswerResultMcpRequest;
use RefactorCircus\Dromedary\Domains\Chart\Resources\ChartResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Save what an answer found, without a drawing: the rows of its last successful query, kept as a saved chart shown as a table, or as one figure when it is a single value.')]
final class SaveAnswerResultTool extends Tool
{
    public function handle(SaveAnswerResultMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'answer' => $schema->string()->description('The answer id.')->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function outputSchema(JsonSchema $schema): array
    {
        return ChartResource::structuredSchema($schema);
    }
}
