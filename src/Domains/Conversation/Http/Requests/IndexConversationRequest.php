<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Dromedary\Domains\Conversation\Actions\ListConversationsAction;
use RefactorCircus\Dromedary\Domains\Conversation\Data\ListConversationsData;
use RefactorCircus\Dromedary\Domains\Conversation\Models\ConversationModel;
use RefactorCircus\Dromedary\Domains\Conversation\Resources\ConversationResource;
use RefactorCircus\Dromedary\Http\Requests\Request;

final class IndexConversationRequest extends Request
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('viewAny', ConversationModel::class);
    }

    public function rules(): array
    {
        return ListConversationsData::rules();
    }

    public function persist(): JsonResponse
    {
        return ConversationResource::collection(app(ListConversationsAction::class)->execute(ListConversationsData::fromValidated($this->validated()), $this->holds('view_any_conversation') ? null : $this->actor()))->response();
    }
}
