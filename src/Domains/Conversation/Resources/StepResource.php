<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Dromedary\Domains\Conversation\Models\StepModel;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * One thing the analyst did while answering.
 *
 * @mixin StepModel
 */
final class StepResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'position' => $schema->integer()->required(),
            'tool' => $schema->string()->description('list-tables, describe-table, run-query, render-chart or search-text.')->required(),
            'input' => $schema->string()->nullable()->description('The query, the table or the chart title the tool was called with.')->required(),
            'row_count' => $schema->integer()->nullable()->required(),
            'duration_ms' => $schema->integer()->nullable()->required(),
            'error' => $schema->string()->nullable()->description('Why the call was refused or failed, as the analyst was told.')->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var StepModel $step */
        $step = $this->resource;

        return [
            'position' => $step->position,
            'tool' => $step->tool,
            'input' => $step->input,
            'row_count' => $step->row_count,
            'duration_ms' => $step->duration_ms,
            'error' => $step->error,
        ];
    }
}
