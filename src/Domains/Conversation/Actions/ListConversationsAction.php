<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Actions;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Dromedary\Domains\Conversation\Data\ListConversationsData;
use RefactorCircus\Dromedary\Domains\Conversation\Events\ConversationsListedActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Events\ConversationsListingActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Models\ConversationModel;
use RefactorCircus\Keystone\Actions\Action;

/**
 * Conversations, most recently active first, a cursor page at a time.
 */
final class ListConversationsAction extends Action
{
    /**
     * @param  Model|null  $owner  Only this person's conversations.
     * @return CursorPaginator<int, ConversationModel>
     */
    protected function handle(ListConversationsData $data = new ListConversationsData, ?Model $owner = null): CursorPaginator
    {
        ConversationsListingActionEvent::dispatch($data);

        $result = $this->perform($data, $owner);

        ConversationsListedActionEvent::dispatch($data);

        return $result;
    }

    /**
     * @param  Model|null  $owner  Only this person's conversations.
     * @return CursorPaginator<int, ConversationModel>
     */
    private function perform(ListConversationsData $data = new ListConversationsData, ?Model $owner = null): CursorPaginator
    {
        $query = ConversationModel::query();

        if ($owner !== null) {
            $query->where('user_type', $owner->getMorphClass())->where('user_id', (string) $owner->getKey());
        }

        if ($data->source !== null && $data->source !== '') {
            $query->where('source', $data->source);
        }

        return $query->orderByDesc('updated_at')->orderByDesc('id')->cursorPaginate($data->perPage, ['*'], 'cursor', $data->cursor);
    }
}
