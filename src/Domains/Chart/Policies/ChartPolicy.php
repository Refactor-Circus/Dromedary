<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Dromedary\Domains\Chart\Models\ChartModel;
use RefactorCircus\Dromedary\Domains\Source\Services\SourceAccess;
use RefactorCircus\Dromedary\Domains\Source\Services\SourceRegistry;
use RefactorCircus\Dromedary\Support\Policies\Policy;

/**
 * A chart is seen by whoever may see the answer it came from. Once saved it
 * is seen by everyone who may query its source, so a dashboard it is placed
 * on can be shared. Whoever saved it, and holders of `manage_charts`, may
 * rename it, change its period and stop keeping it.
 */
class ChartPolicy extends Policy
{
    public function viewAny(Model $user): bool
    {
        return $user instanceof Authenticatable;
    }

    public function view(Model $user, ChartModel $chart): bool
    {
        if ($chart->saved_at !== null && $this->mayQuery($user, $chart)) {
            return true;
        }

        return $this->seesAnswer($user, $chart);
    }

    public function save(Model $user, ChartModel $chart): bool
    {
        return $this->seesAnswer($user, $chart) && $this->mayQuery($user, $chart);
    }

    public function update(Model $user, ChartModel $chart): bool
    {
        if ($chart->saved_at === null) {
            return false;
        }

        return $this->holds($user, 'manage_charts')
            || ($chart->saved_by !== null && $user instanceof Authenticatable && (string) $user->getAuthIdentifier() === $chart->saved_by);
    }

    public function unsave(Model $user, ChartModel $chart): bool
    {
        return $this->update($user, $chart);
    }

    private function seesAnswer(Model $user, ChartModel $chart): bool
    {
        $message = $chart->message;

        return $message !== null && $user instanceof Authenticatable && $this->allowsOn($user, 'view', $message);
    }

    private function mayQuery(Model $user, ChartModel $chart): bool
    {
        $sources = app(SourceRegistry::class);

        return $user instanceof Authenticatable
            && $sources->has($chart->source)
            && app(SourceAccess::class)->allows($user, $sources->find($chart->source));
    }
}
