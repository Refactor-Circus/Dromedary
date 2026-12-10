<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Dromedary\Domains\Dashboard\Actions\UpdateDashboardAction;
use RefactorCircus\Dromedary\Domains\Dashboard\Data\UpdateDashboardData;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\DashboardModel;
use RefactorCircus\Dromedary\Domains\Dashboard\Resources\DashboardResource;
use RefactorCircus\Dromedary\Mcp\Requests\Request;

final class UpdateDashboardMcpRequest extends Request
{
    private ?DashboardModel $resolvedDashboard = null;

    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('update', $this->dashboard());
    }

    protected function rules(): array
    {
        return ['dashboard' => ['required', 'string']] + UpdateDashboardData::rules();
    }

    protected function handle(array $validated): ResponseFactory
    {
        return (new DashboardResource(app(UpdateDashboardAction::class)->execute($this->dashboard(), UpdateDashboardData::fromValidated($validated))))->toStructuredResponse();
    }

    private function dashboard(): DashboardModel
    {
        return $this->resolvedDashboard ??= DashboardModel::query()->where('uuid', $this->get('dashboard'))->firstOrFail();
    }
}
