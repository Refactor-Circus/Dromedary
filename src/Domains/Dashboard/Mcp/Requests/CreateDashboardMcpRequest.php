<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Dromedary\Domains\Dashboard\Actions\CreateDashboardAction;
use RefactorCircus\Dromedary\Domains\Dashboard\Data\CreateDashboardData;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\DashboardModel;
use RefactorCircus\Dromedary\Domains\Dashboard\Resources\DashboardResource;
use RefactorCircus\Dromedary\Mcp\Requests\Request;

final class CreateDashboardMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('create', DashboardModel::class);
    }

    protected function rules(): array
    {
        return CreateDashboardData::rules();
    }

    protected function handle(array $validated): ResponseFactory
    {
        return (new DashboardResource(app(CreateDashboardAction::class)->execute(CreateDashboardData::fromValidated($validated))))->toStructuredResponse();
    }
}
