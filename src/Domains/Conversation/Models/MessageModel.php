<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use RefactorCircus\Dromedary\Domains\Conversation\Enums\AnswerStatus;
use RefactorCircus\Dromedary\Domains\Conversation\Enums\MessageRole;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\ChartModel;
use RefactorCircus\Dromedary\Support\Concerns\HasPublicUuid;
use RefactorCircus\Dromedary\Support\Tables;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;

/**
 * A question (role user) or an answer (role assistant) in a conversation.
 *
 * @property int $id
 * @property string $uuid
 * @property int $conversation_id
 * @property MessageRole $role
 * @property string|null $content
 * @property AnswerStatus|null $status
 * @property string|null $failure
 * @property Carbon|null $verified_at
 * @property array<string, int>|null $usage
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property ConversationModel $conversation
 * @property Collection<int, StepModel> $steps
 * @property Collection<int, ChartModel> $charts
 */
final class MessageModel extends Model
{
    use DispatchesModelEvents;
    use HasPublicUuid;

    protected $guarded = ['id'];

    public function getTable(): string
    {
        return Tables::name('messages');
    }

    /**
     * @return BelongsTo<ConversationModel, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ConversationModel::class, 'conversation_id');
    }

    /**
     * @return HasMany<StepModel, $this>
     */
    public function steps(): HasMany
    {
        return $this->hasMany(StepModel::class, 'message_id')->orderBy('position');
    }

    /**
     * @return HasMany<ChartModel, $this>
     */
    public function charts(): HasMany
    {
        return $this->hasMany(ChartModel::class, 'message_id')->orderBy('id');
    }

    public function isAnswer(): bool
    {
        return $this->role === MessageRole::Assistant;
    }

    /**
     * The question this answer answers: the user message just before it.
     */
    public function question(): ?self
    {
        return self::query()
            ->where('conversation_id', $this->conversation_id)
            ->where('role', MessageRole::User)
            ->where('id', '<', $this->id)
            ->orderByDesc('id')
            ->first();
    }

    protected function casts(): array
    {
        return [
            'role' => MessageRole::class,
            'status' => AnswerStatus::class,
            'usage' => 'array',
            'verified_at' => 'datetime',
        ];
    }
}
