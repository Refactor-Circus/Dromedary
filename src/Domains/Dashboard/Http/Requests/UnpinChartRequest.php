<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Dromedary\Domains\Dashboard\Actions\UnpinChartAction;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\ChartModel;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\DashboardModel;
use RefactorCircus\Dromedary\Domains\Dashboard\Resources\DashboardResource;
use RefactorCircus\Dromedary\Http\Requests\Request;

final class UnpinChartRequest extends Request
{
    private ?DashboardModel $resolvedDashboard = null;

    private ?ChartModel $resolvedChart = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('update', $this->dashboard());
    }

    public function persist(): JsonResponse
    {
        return (new DashboardResource(app(UnpinChartAction::class)->execute($this->dashboard(), $this->chart())))->response();
    }

    private function dashboard(): DashboardModel
    {
        return $this->resolvedDashboard ??= DashboardModel::query()->where('uuid', $this->route('dashboard'))->firstOrFail();
    }

    private function chart(): ChartModel
    {
        return $this->resolvedChart ??= ChartModel::query()->where('uuid', $this->route('chart'))->firstOrFail();
    }
}
