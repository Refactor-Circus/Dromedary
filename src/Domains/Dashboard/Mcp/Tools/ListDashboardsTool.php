<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Dromedary\Domains\Dashboard\Data\ListDashboardsData;
use RefactorCircus\Dromedary\Domains\Dashboard\Mcp\Requests\ListDashboardsMcpRequest;
use RefactorCircus\Dromedary\Domains\Dashboard\Resources\DashboardResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('List dashboards by name. Cursor paginated.')]
final class ListDashboardsTool extends Tool
{
    public function handle(ListDashboardsMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'source' => $schema->string()->description('Only dashboards of this source.'),
        ] + ListDashboardsData::pagination()->schema($schema);
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return DashboardResource::collectionSchema($schema, ListDashboardsData::pagination());
    }
}
