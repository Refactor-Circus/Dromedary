<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Dromedary\Domains\Conversation\Actions\ShowConversationAction;
use RefactorCircus\Dromedary\Domains\Conversation\Models\ConversationModel;
use RefactorCircus\Dromedary\Domains\Conversation\Resources\ConversationResource;
use RefactorCircus\Dromedary\Mcp\Requests\Request;

final class ShowConversationMcpRequest extends Request
{
    private ?ConversationModel $resolvedConversation = null;

    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('view', $this->conversation());
    }

    protected function rules(): array
    {
        return ['conversation' => ['required', 'string']];
    }

    protected function handle(array $validated): ResponseFactory
    {
        return (new ConversationResource(app(ShowConversationAction::class)->execute($this->conversation())))->toStructuredResponse();
    }

    private function conversation(): ConversationModel
    {
        return $this->resolvedConversation ??= ConversationModel::query()->where('uuid', $this->get('conversation'))->firstOrFail();
    }
}
