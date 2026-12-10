<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;
use RefactorCircus\Dromedary\Support\Concerns\HasPublicUuid;
use RefactorCircus\Dromedary\Support\Tables;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;

/**
 * A chart the agent rendered: a Vega-Lite spec and the query that produces its data.
 *
 * @property int $id
 * @property string $uuid
 * @property int|null $message_id
 * @property string $source
 * @property string $title
 * @property array<string, mixed> $spec
 * @property string $query
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property MessageModel|null $message
 */
final class ChartModel extends Model
{
    use DispatchesModelEvents;
    use HasPublicUuid;

    protected $guarded = ['id'];

    public function getTable(): string
    {
        return Tables::name('charts');
    }

    /**
     * @return BelongsTo<MessageModel, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(MessageModel::class, 'message_id');
    }

    /**
     * @return BelongsToMany<DashboardModel, $this>
     */
    public function dashboards(): BelongsToMany
    {
        return $this->belongsToMany(DashboardModel::class, Tables::name('dashboard_chart'), 'chart_id', 'dashboard_id');
    }

    protected function casts(): array
    {
        return [
            'spec' => 'array',
        ];
    }
}
