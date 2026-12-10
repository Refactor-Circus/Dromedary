<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Dromedary\Domains\Chart\Actions\ListChartsAction;
use RefactorCircus\Dromedary\Domains\Chart\Data\ListChartsData;
use RefactorCircus\Dromedary\Domains\Chart\Models\ChartModel;
use RefactorCircus\Dromedary\Domains\Chart\Resources\ChartResource;
use RefactorCircus\Dromedary\Mcp\Requests\Request;

final class ListChartsMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('viewAny', ChartModel::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return ListChartsData::rules();
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    protected function handle(array $validated): ResponseFactory
    {
        return ChartResource::collection(app(ListChartsAction::class)->execute(ListChartsData::fromValidated($validated), $this->queryableSources()))->toStructuredResponse();
    }
}
