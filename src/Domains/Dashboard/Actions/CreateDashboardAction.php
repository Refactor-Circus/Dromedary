<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Dromedary\Domains\Dashboard\Data\CreateDashboardData;
use RefactorCircus\Dromedary\Domains\Dashboard\Events\DashboardCreatedActionEvent;
use RefactorCircus\Dromedary\Domains\Dashboard\Events\DashboardCreatingActionEvent;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\DashboardModel;
use RefactorCircus\Dromedary\Domains\Source\Services\SourceRegistry;
use RefactorCircus\Keystone\Actions\Action;

/**
 * Create a dashboard for one source.
 */
final class CreateDashboardAction extends Action
{
    public function __construct(
        private readonly SourceRegistry $sources,
    ) {}

    protected function handle(CreateDashboardData $data): DashboardModel
    {
        DashboardCreatingActionEvent::dispatch($data);

        $result = DB::transaction(fn (): DashboardModel => $this->perform($data));

        DashboardCreatedActionEvent::dispatch($result);

        return $result;
    }

    private function perform(CreateDashboardData $data): DashboardModel
    {
        if (! $this->sources->has($data->source)) {
            throw ValidationException::withMessages(['source' => "No data source [{$data->source}] is configured."]);
        }

        return DashboardModel::query()->create(['source' => $data->source, 'name' => $data->name]);
    }
}
