<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Dromedary\Domains\Dashboard\Actions\ListDashboardsAction;
use RefactorCircus\Dromedary\Domains\Dashboard\Data\ListDashboardsData;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\DashboardModel;
use RefactorCircus\Dromedary\Domains\Dashboard\Resources\DashboardResource;
use RefactorCircus\Dromedary\Mcp\Requests\Request;

final class ListDashboardsMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('viewAny', DashboardModel::class);
    }

    protected function rules(): array
    {
        return ListDashboardsData::rules();
    }

    protected function handle(array $validated): ResponseFactory
    {
        return DashboardResource::collection(app(ListDashboardsAction::class)->execute(ListDashboardsData::fromValidated($validated)))->toStructuredResponse();
    }
}
