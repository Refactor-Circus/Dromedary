<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;
use RefactorCircus\Dromedary\Support\Concerns\HasPublicUuid;
use RefactorCircus\Dromedary\Support\Tables;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;

/**
 * A chart the agent rendered: a Vega-Lite spec and the query that produces
 * its data. A query with a time range has a default period (`range`). A saved
 * chart is kept without its conversation.
 *
 * @property int $id
 * @property string $uuid
 * @property int|null $message_id
 * @property string $source
 * @property string $title
 * @property array<string, mixed> $spec
 * @property string $query
 * @property string|null $range
 * @property Carbon|null $saved_at
 * @property string|null $saved_by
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

    protected function casts(): array
    {
        return [
            'spec' => 'array',
            'saved_at' => 'datetime',
        ];
    }
}
