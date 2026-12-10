<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Dromedary\Domains\Chart\Models\ChartModel;
use RefactorCircus\Dromedary\Domains\Chart\Support\RenderedChart;
use RefactorCircus\Dromedary\Domains\Source\Support\TimeRange;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * A chart: its Vega-Lite spec and the query behind it, with the rows that
 * query returns now when the chart is shown.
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
            'spec' => $schema->object()->description('A Vega-Lite spec without data; its fields name the columns of the data. `{"display": "table"}` for a saved result with no drawing: show its rows as a table, and a single cell as one figure.')->required(),
            'query' => $schema->string()->required(),
            'range' => $schema->string()->nullable()->description('The period the chart shows by default, one of: '.implode(', ', TimeRange::PRESETS).'. Null when its query takes no time range, so it always shows the same rows.')->required(),
            'saved' => $schema->boolean()->description('Whether the chart is kept: listed with the saved charts and seen by everyone who may query its source.')->required(),
            'saved_at' => $schema->string()->nullable()->required(),
            'created_at' => $schema->string()->required(),
            'window' => $schema->object([
                'range' => $schema->string()->nullable()->description('The named range, or null for two picked dates.')->required(),
                'from' => $schema->string()->required(),
                'to' => $schema->string()->description('Exclusive.')->required(),
            ])->nullable()->description('The period the rows are for. Null for a chart without a time range. Only when the chart is shown.'),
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
            'range' => $chart->range,
            'saved' => $chart->saved_at !== null,
            'saved_at' => $chart->saved_at?->toIso8601String(),
            'created_at' => $chart->created_at->toIso8601String(),
            'window' => $this->when($rendered !== null, fn (): ?array => $rendered?->window?->toArray()),
            'result' => $this->when($rendered !== null, fn (): array => [
                'columns' => $rendered->columns ?? [],
                'rows' => $rendered->rows ?? [],
                'truncated' => $rendered->truncated ?? false,
            ]),
            'error' => $this->when($rendered !== null, fn (): ?string => $rendered?->error),
        ];
    }
}
