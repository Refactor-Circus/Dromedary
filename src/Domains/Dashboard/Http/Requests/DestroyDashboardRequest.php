<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Http\Requests;

use RefactorCircus\Dromedary\Domains\Dashboard\Actions\DeleteDashboardAction;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\DashboardModel;
use RefactorCircus\Dromedary\Http\Requests\Request;
use Symfony\Component\HttpFoundation\Response;

final class DestroyDashboardRequest extends Request
{
    private ?DashboardModel $resolvedDashboard = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('delete', $this->dashboard());
    }

    public function persist(): Response
    {
        app(DeleteDashboardAction::class)->execute($this->dashboard());

        return new Response(status: 204);
    }

    private function dashboard(): DashboardModel
    {
        return $this->resolvedDashboard ??= DashboardModel::query()->where('uuid', $this->route('dashboard'))->firstOrFail();
    }
}
