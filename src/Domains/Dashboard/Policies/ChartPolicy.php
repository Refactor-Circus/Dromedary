<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\ChartModel;
use RefactorCircus\Dromedary\Support\Policies\Policy;

/**
 * A chart is seen by whoever may see the answer it came from, and by anyone with `view_dashboards` once it is pinned.
 */
class ChartPolicy extends Policy
{
    public function view(Model $user, ChartModel $chart): bool
    {
        if ($this->holds($user, 'view_dashboards') && $chart->dashboards()->exists()) {
            return true;
        }

        $message = $chart->message;

        return $message !== null && $user instanceof Authenticatable && $this->allowsOn($user, 'view', $message);
    }
}
