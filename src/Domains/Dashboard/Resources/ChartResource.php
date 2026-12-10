<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\ChartModel;
use RefactorCircus\Dromedary\Domains\Dashboard\Support\RenderedChart;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * A chart: its Vega-Lite spec and the query behind it, with the rows that query returns now when the chart itself is shown.
 *
 * @mixin ChartModel
 */
final class ChartResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->required(),
            'source' => $schema->string()->required(),
            'title' => $schema->string()->required(),
            'spec' => $schema->object()->description('A Vega-Lite spec without data; its fields name the columns of the data.')->required(),
            'query' => $schema->string()->required(),
            'created_at' => $schema->string()->required(),
            'result' => $schema->object([
                'columns' => $schema->array()->items($schema->string())->required(),
                'rows' => $schema->array()->items($schema->object())->required(),
                'truncated' => $schema->boolean()->required(),
            ])->description('The rows the query returns now. Only when the chart is shown.'),
            'error' => $schema->string()->nullable()->description('Why the query could not run. Only when the chart is shown.'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $rendered = $this->resource instanceof RenderedChart ? $this->resource : null;
        /** @var ChartModel $chart */
        $chart = $rendered === null ? $this->resource : $rendered->chart;

        return [
            'id' => $chart->uuid,
            'source' => $chart->source,
            'title' => $chart->title,
            'spec' => $chart->spec,
            'query' => $chart->query,
            'created_at' => $chart->created_at->toIso8601String(),
            'result' => $this->when($rendered !== null, fn (): array => [
                'columns' => $rendered->columns ?? [],
                'rows' => $rendered->rows ?? [],
                'truncated' => $rendered->truncated ?? false,
            ]),
            'error' => $this->when($rendered !== null, fn (): ?string => $rendered?->error),
        ];
    }
}
