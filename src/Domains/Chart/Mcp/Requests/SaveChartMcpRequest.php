<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Dromedary\Domains\Chart\Actions\SaveChartAction;
use RefactorCircus\Dromedary\Domains\Chart\Models\ChartModel;
use RefactorCircus\Dromedary\Domains\Chart\Resources\ChartResource;
use RefactorCircus\Dromedary\Mcp\Requests\Request;

final class SaveChartMcpRequest extends Request
{
    private ?ChartModel $resolvedChart = null;

    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('save', $this->chart());
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return ['chart' => ['required', 'string']];
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    protected function handle(array $validated): ResponseFactory
    {
        return (new ChartResource(app(SaveChartAction::class)->execute($this->chart(), $this->user())))->toStructuredResponse();
    }

    private function chart(): ChartModel
    {
        return $this->resolvedChart ??= ChartModel::query()->where('uuid', $this->get('chart'))->firstOrFail();
    }
}
