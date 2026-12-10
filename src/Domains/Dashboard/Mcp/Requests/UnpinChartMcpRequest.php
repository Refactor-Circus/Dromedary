<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Dromedary\Domains\Dashboard\Actions\UnpinChartAction;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\ChartModel;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\DashboardModel;
use RefactorCircus\Dromedary\Domains\Dashboard\Resources\DashboardResource;
use RefactorCircus\Dromedary\Mcp\Requests\Request;

final class UnpinChartMcpRequest extends Request
{
    private ?DashboardModel $resolvedDashboard = null;

    private ?ChartModel $resolvedChart = null;

    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('update', $this->dashboard());
    }

    protected function rules(): array
    {
        return ['dashboard' => ['required', 'string'], 'chart' => ['required', 'string']];
    }

    protected function handle(array $validated): ResponseFactory
    {
        return (new DashboardResource(app(UnpinChartAction::class)->execute($this->dashboard(), $this->chart())))->toStructuredResponse();
    }

    private function dashboard(): DashboardModel
    {
        return $this->resolvedDashboard ??= DashboardModel::query()->where('uuid', $this->get('dashboard'))->firstOrFail();
    }

    private function chart(): ChartModel
    {
        return $this->resolvedChart ??= ChartModel::query()->where('uuid', $this->get('chart'))->firstOrFail();
    }
}
