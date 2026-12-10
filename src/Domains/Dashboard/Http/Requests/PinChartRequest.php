<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Dromedary\Domains\Dashboard\Actions\PinChartAction;
use RefactorCircus\Dromedary\Domains\Dashboard\Data\PinChartData;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\DashboardModel;
use RefactorCircus\Dromedary\Domains\Dashboard\Resources\DashboardResource;
use RefactorCircus\Dromedary\Http\Requests\Request;

final class PinChartRequest extends Request
{
    private ?DashboardModel $resolvedDashboard = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('update', $this->dashboard());
    }

    public function rules(): array
    {
        return PinChartData::rules();
    }

    public function persist(): JsonResponse
    {
        return (new DashboardResource(app(PinChartAction::class)->execute($this->dashboard(), PinChartData::fromValidated($this->validated()))))->response();
    }

    private function dashboard(): DashboardModel
    {
        return $this->resolvedDashboard ??= DashboardModel::query()->where('uuid', $this->route('dashboard'))->firstOrFail();
    }
}
