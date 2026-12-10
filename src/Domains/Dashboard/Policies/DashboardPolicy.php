<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Policies;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\DashboardModel;
use RefactorCircus\Dromedary\Support\Policies\Policy;

/**
 * Dashboards are shared per source: `view_dashboards` reads them, `manage_dashboards` changes them and pins charts.
 */
class DashboardPolicy extends Policy
{
    public function viewAny(Model $user): bool
    {
        return $this->holds($user, 'view_dashboards');
    }

    public function view(Model $user, DashboardModel $dashboard): bool
    {
        return $this->holds($user, 'view_dashboards');
    }

    public function create(Model $user): bool
    {
        return $this->holds($user, 'manage_dashboards');
    }

    public function update(Model $user, DashboardModel $dashboard): bool
    {
        return $this->holds($user, 'manage_dashboards');
    }

    public function delete(Model $user, DashboardModel $dashboard): bool
    {
        return $this->holds($user, 'manage_dashboards');
    }
}
