<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Dromedary\Domains\Dashboard\Actions\ShowChartAction;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\ChartModel;
use RefactorCircus\Dromedary\Domains\Dashboard\Resources\ChartResource;
use RefactorCircus\Dromedary\Mcp\Requests\Request;

final class ShowChartMcpRequest extends Request
{
    private ?ChartModel $resolvedChart = null;

    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('view', $this->chart());
    }

    protected function rules(): array
    {
        return ['chart' => ['required', 'string']];
    }

    protected function handle(array $validated): ResponseFactory
    {
        return (new ChartResource(app(ShowChartAction::class)->execute($this->chart())))->toStructuredResponse();
    }

    private function chart(): ChartModel
    {
        return $this->resolvedChart ??= ChartModel::query()->where('uuid', $this->get('chart'))->firstOrFail();
    }
}
