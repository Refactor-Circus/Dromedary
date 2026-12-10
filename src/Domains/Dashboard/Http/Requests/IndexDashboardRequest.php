<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Dromedary\Domains\Dashboard\Actions\ListDashboardsAction;
use RefactorCircus\Dromedary\Domains\Dashboard\Data\ListDashboardsData;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\DashboardModel;
use RefactorCircus\Dromedary\Domains\Dashboard\Resources\DashboardResource;
use RefactorCircus\Dromedary\Http\Requests\Request;

final class IndexDashboardRequest extends Request
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('viewAny', DashboardModel::class);
    }

    public function rules(): array
    {
        return ListDashboardsData::rules();
    }

    public function persist(): JsonResponse
    {
        return DashboardResource::collection(app(ListDashboardsAction::class)->execute(ListDashboardsData::fromValidated($this->validated())))->response();
    }
}
