<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Dromedary\Domains\Conversation\Actions\ListConversationsAction;
use RefactorCircus\Dromedary\Domains\Conversation\Data\ListConversationsData;
use RefactorCircus\Dromedary\Domains\Conversation\Models\ConversationModel;
use RefactorCircus\Dromedary\Domains\Conversation\Resources\ConversationResource;
use RefactorCircus\Dromedary\Mcp\Requests\Request;

final class ListConversationsMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('viewAny', ConversationModel::class);
    }

    protected function rules(): array
    {
        return ListConversationsData::rules();
    }

    protected function handle(array $validated): ResponseFactory
    {
        return ConversationResource::collection(app(ListConversationsAction::class)->execute(ListConversationsData::fromValidated($validated), $this->holds('view_any_conversation') ? null : $this->actor()))->toStructuredResponse();
    }
}
