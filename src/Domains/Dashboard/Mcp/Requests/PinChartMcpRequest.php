<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Dromedary\Domains\Dashboard\Actions\PinChartAction;
use RefactorCircus\Dromedary\Domains\Dashboard\Data\PinChartData;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\DashboardModel;
use RefactorCircus\Dromedary\Domains\Dashboard\Resources\DashboardResource;
use RefactorCircus\Dromedary\Mcp\Requests\Request;

final class PinChartMcpRequest extends Request
{
    private ?DashboardModel $resolvedDashboard = null;

    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('update', $this->dashboard());
    }

    protected function rules(): array
    {
        return ['dashboard' => ['required', 'string']] + PinChartData::rules();
    }

    protected function handle(array $validated): ResponseFactory
    {
        return (new DashboardResource(app(PinChartAction::class)->execute($this->dashboard(), PinChartData::fromValidated($validated))))->toStructuredResponse();
    }

    private function dashboard(): DashboardModel
    {
        return $this->resolvedDashboard ??= DashboardModel::query()->where('uuid', $this->get('dashboard'))->firstOrFail();
    }
}
