<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use RefactorCircus\Dromedary\Support\Concerns\HasPublicUuid;
use RefactorCircus\Dromedary\Support\Tables;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;

/**
 * A thread of questions about one source, owned by the user who started it.
 *
 * @property int $id
 * @property string $uuid
 * @property string|null $user_type
 * @property string|null $user_id
 * @property string $source
 * @property string $title
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Collection<int, MessageModel> $messages
 */
final class ConversationModel extends Model
{
    use DispatchesModelEvents;
    use HasPublicUuid;

    protected $guarded = ['id'];

    public function getTable(): string
    {
        return Tables::name('conversations');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function user(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return HasMany<MessageModel, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(MessageModel::class, 'conversation_id')->orderBy('id');
    }

    /**
     * Whether the conversation was started by the given user.
     */
    public function ownedBy(?Model $user): bool
    {
        return $user !== null
            && $this->user_type === $user->getMorphClass()
            && $this->user_id === (string) $user->getKey();
    }
}
