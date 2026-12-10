<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Dromedary\Domains\Chart\Actions\ShowChartAction;
use RefactorCircus\Dromedary\Domains\Chart\Data\ShowChartData;
use RefactorCircus\Dromedary\Domains\Chart\Models\ChartModel;
use RefactorCircus\Dromedary\Domains\Chart\Resources\ChartResource;
use RefactorCircus\Dromedary\Mcp\Requests\Request;

final class ShowChartMcpRequest extends Request
{
    private ?ChartModel $resolvedChart = null;

    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('view', $this->chart());
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return ['chart' => ['required', 'string']] + ShowChartData::rules();
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    protected function handle(array $validated): ResponseFactory
    {
        return (new ChartResource(app(ShowChartAction::class)->execute($this->chart(), ShowChartData::fromValidated($validated))))->toStructuredResponse();
    }

    private function chart(): ChartModel
    {
        return $this->resolvedChart ??= ChartModel::query()->where('uuid', $this->get('chart'))->firstOrFail();
    }
}
