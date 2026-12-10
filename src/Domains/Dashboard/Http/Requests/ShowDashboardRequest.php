<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Dromedary\Domains\Dashboard\Actions\ShowDashboardAction;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\DashboardModel;
use RefactorCircus\Dromedary\Domains\Dashboard\Resources\DashboardResource;
use RefactorCircus\Dromedary\Http\Requests\Request;

final class ShowDashboardRequest extends Request
{
    private ?DashboardModel $resolvedDashboard = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('view', $this->dashboard());
    }

    public function persist(): JsonResponse
    {
        return (new DashboardResource(app(ShowDashboardAction::class)->execute($this->dashboard())))->response();
    }

    private function dashboard(): DashboardModel
    {
        return $this->resolvedDashboard ??= DashboardModel::query()->where('uuid', $this->route('dashboard'))->firstOrFail();
    }
}
