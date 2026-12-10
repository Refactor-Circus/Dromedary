<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Dromedary\Domains\Dashboard\Actions\UpdateDashboardAction;
use RefactorCircus\Dromedary\Domains\Dashboard\Data\UpdateDashboardData;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\DashboardModel;
use RefactorCircus\Dromedary\Domains\Dashboard\Resources\DashboardResource;
use RefactorCircus\Dromedary\Http\Requests\Request;

final class UpdateDashboardRequest extends Request
{
    private ?DashboardModel $resolvedDashboard = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('update', $this->dashboard());
    }

    public function rules(): array
    {
        return UpdateDashboardData::rules();
    }

    public function persist(): JsonResponse
    {
        return (new DashboardResource(app(UpdateDashboardAction::class)->execute($this->dashboard(), UpdateDashboardData::fromValidated($this->validated()))))->response();
    }

    private function dashboard(): DashboardModel
    {
        return $this->resolvedDashboard ??= DashboardModel::query()->where('uuid', $this->route('dashboard'))->firstOrFail();
    }
}
