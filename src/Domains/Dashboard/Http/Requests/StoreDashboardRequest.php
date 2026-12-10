<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Dromedary\Domains\Dashboard\Actions\CreateDashboardAction;
use RefactorCircus\Dromedary\Domains\Dashboard\Data\CreateDashboardData;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\DashboardModel;
use RefactorCircus\Dromedary\Domains\Dashboard\Resources\DashboardResource;
use RefactorCircus\Dromedary\Http\Requests\Request;

final class StoreDashboardRequest extends Request
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('create', DashboardModel::class);
    }

    public function rules(): array
    {
        return CreateDashboardData::rules();
    }

    public function persist(): JsonResponse
    {
        return (new DashboardResource(app(CreateDashboardAction::class)->execute(CreateDashboardData::fromValidated($this->validated()))))->response()->setStatusCode(201);
    }
}
