<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Mcp\Requests;

use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Dromedary\Domains\Dashboard\Actions\DeleteDashboardAction;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\DashboardModel;
use RefactorCircus\Dromedary\Mcp\Requests\Request;

final class DeleteDashboardMcpRequest extends Request
{
    private ?DashboardModel $resolvedDashboard = null;

    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('delete', $this->dashboard());
    }

    protected function rules(): array
    {
        return ['dashboard' => ['required', 'string']];
    }

    protected function handle(array $validated): ResponseFactory
    {
        app(DeleteDashboardAction::class)->execute($this->dashboard());

        return Response::structured(['deleted' => true]);
    }

    private function dashboard(): DashboardModel
    {
        return $this->resolvedDashboard ??= DashboardModel::query()->where('uuid', $this->get('dashboard'))->firstOrFail();
    }
}
