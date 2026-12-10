<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use RefactorCircus\Dromedary\Support\Tables;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;

/**
 * One thing the agent did while answering: a tool call, with its query, row count and error. Never the rows.
 *
 * @property int $id
 * @property int $message_id
 * @property int $position
 * @property string $tool
 * @property string|null $input
 * @property int|null $row_count
 * @property int|null $duration_ms
 * @property string|null $error
 * @property Carbon $created_at
 * @property MessageModel $message
 */
final class StepModel extends Model
{
    use DispatchesModelEvents;

    protected $guarded = ['id'];

    public function getTable(): string
    {
        return Tables::name('steps');
    }

    public const UPDATED_AT = null;

    /**
     * @return BelongsTo<MessageModel, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(MessageModel::class, 'message_id');
    }
}
