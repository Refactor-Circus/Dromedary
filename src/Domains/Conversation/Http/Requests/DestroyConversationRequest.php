<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Http\Requests;

use RefactorCircus\Dromedary\Domains\Conversation\Actions\DeleteConversationAction;
use RefactorCircus\Dromedary\Domains\Conversation\Models\ConversationModel;
use RefactorCircus\Dromedary\Http\Requests\Request;
use Symfony\Component\HttpFoundation\Response;

final class DestroyConversationRequest extends Request
{
    private ?ConversationModel $resolvedConversation = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('delete', $this->conversation());
    }

    public function persist(): Response
    {
        app(DeleteConversationAction::class)->execute($this->conversation());

        return new Response(status: 204);
    }

    private function conversation(): ConversationModel
    {
        return $this->resolvedConversation ??= ConversationModel::query()->where('uuid', $this->route('conversation'))->firstOrFail();
    }
}
