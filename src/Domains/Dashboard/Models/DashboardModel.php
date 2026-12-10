<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use RefactorCircus\Dromedary\Support\Concerns\HasPublicUuid;
use RefactorCircus\Dromedary\Support\Tables;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;

/**
 * A named set of pinned charts for one source; each chart re-runs its query when viewed.
 *
 * @property int $id
 * @property string $uuid
 * @property string $source
 * @property string $name
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Collection<int, ChartModel> $charts
 */
final class DashboardModel extends Model
{
    use DispatchesModelEvents;
    use HasPublicUuid;

    protected $guarded = ['id'];

    public function getTable(): string
    {
        return Tables::name('dashboards');
    }

    /**
     * @return BelongsToMany<ChartModel, $this>
     */
    public function charts(): BelongsToMany
    {
        return $this->belongsToMany(ChartModel::class, Tables::name('dashboard_chart'), 'dashboard_id', 'chart_id')
            ->withPivot('position')
            ->orderByPivot('position');
    }
}
