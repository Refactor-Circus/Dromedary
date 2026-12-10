<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Dromedary\Domains\Chart\Data\ListChartsData;
use RefactorCircus\Dromedary\Domains\Chart\Mcp\Requests\ListChartsMcpRequest;
use RefactorCircus\Dromedary\Domains\Chart\Resources\ChartResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('List the saved charts of the sources you may query, newest first. Cursor paginated.')]
final class ListChartsTool extends Tool
{
    public function handle(ListChartsMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'source' => $schema->string()->description('Only charts of this source.'),
        ] + ListChartsData::pagination()->schema($schema);
    }

    /**
     * @return array<string, mixed>
     */
    public function outputSchema(JsonSchema $schema): array
    {
        return ChartResource::collectionSchema($schema, ListChartsData::pagination());
    }
}
