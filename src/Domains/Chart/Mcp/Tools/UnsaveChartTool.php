<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Dromedary\Domains\Chart\Mcp\Requests\UnsaveChartMcpRequest;
use RefactorCircus\Dromedary\Domains\Chart\Resources\ChartResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Stop keeping a saved chart. One whose conversation is gone is deleted.')]
final class UnsaveChartTool extends Tool
{
    public function handle(UnsaveChartMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'chart' => $schema->string()->description('The chart id.')->required(),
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
