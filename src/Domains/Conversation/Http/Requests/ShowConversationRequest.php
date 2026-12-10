<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Dromedary\Domains\Conversation\Actions\ShowConversationAction;
use RefactorCircus\Dromedary\Domains\Conversation\Models\ConversationModel;
use RefactorCircus\Dromedary\Domains\Conversation\Resources\ConversationResource;
use RefactorCircus\Dromedary\Http\Requests\Request;

final class ShowConversationRequest extends Request
{
    private ?ConversationModel $resolvedConversation = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('view', $this->conversation());
    }

    public function persist(): JsonResponse
    {
        return (new ConversationResource(app(ShowConversationAction::class)->execute($this->conversation())))->response();
    }

    private function conversation(): ConversationModel
    {
        return $this->resolvedConversation ??= ConversationModel::query()->where('uuid', $this->route('conversation'))->firstOrFail();
    }
}
