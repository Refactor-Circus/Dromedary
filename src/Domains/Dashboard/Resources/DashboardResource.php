<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\DashboardModel;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * A dashboard, with its pinned charts in order when one is shown.
 *
 * @mixin DashboardModel
 */
final class DashboardResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->required(),
            'source' => $schema->string()->required(),
            'name' => $schema->string()->required(),
            'updated_at' => $schema->string()->required(),
            'charts_count' => $schema->integer()->description('When dashboards are listed.'),
            'charts' => $schema->array()->items($schema->object(ChartResource::schema($schema)))->description('In order. When one dashboard is shown.'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var DashboardModel $dashboard */
        $dashboard = $this->resource;

        return [
            'id' => $dashboard->uuid,
            'source' => $dashboard->source,
            'name' => $dashboard->name,
            'updated_at' => $dashboard->updated_at->toIso8601String(),
            'charts_count' => $this->whenCounted('charts'),
            'charts' => $this->whenLoaded('charts', fn (): array => ChartResource::collection($dashboard->charts)->resolve($request)),
        ];
    }
}
