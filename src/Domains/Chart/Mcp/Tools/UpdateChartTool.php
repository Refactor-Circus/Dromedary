<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Dromedary\Domains\Chart\Mcp\Requests\UpdateChartMcpRequest;
use RefactorCircus\Dromedary\Domains\Chart\Resources\ChartResource;
use RefactorCircus\Dromedary\Domains\Source\Support\TimeRange;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Rename a saved chart, or change the period it shows by default.')]
final class UpdateChartTool extends Tool
{
    public function handle(UpdateChartMcpRequest $request): Response|ResponseFactory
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
            'title' => $schema->string(),
            'range' => $schema->string()->enum(TimeRange::PRESETS)->description('Only for a chart with a time range.'),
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
