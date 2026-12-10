<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Mcp\Requests;

use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Dromedary\Domains\Conversation\Actions\DeleteConversationAction;
use RefactorCircus\Dromedary\Domains\Conversation\Models\ConversationModel;
use RefactorCircus\Dromedary\Mcp\Requests\Request;

final class DeleteConversationMcpRequest extends Request
{
    private ?ConversationModel $resolvedConversation = null;

    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('delete', $this->conversation());
    }

    protected function rules(): array
    {
        return ['conversation' => ['required', 'string']];
    }

    protected function handle(array $validated): ResponseFactory
    {
        app(DeleteConversationAction::class)->execute($this->conversation());

        return Response::structured(['deleted' => true]);
    }

    private function conversation(): ConversationModel
    {
        return $this->resolvedConversation ??= ConversationModel::query()->where('uuid', $this->get('conversation'))->firstOrFail();
    }
}
