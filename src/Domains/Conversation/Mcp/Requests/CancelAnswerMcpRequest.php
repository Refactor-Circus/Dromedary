<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Dromedary\Domains\Conversation\Actions\CancelAnswerAction;
use RefactorCircus\Dromedary\Domains\Conversation\Enums\MessageRole;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;
use RefactorCircus\Dromedary\Domains\Conversation\Resources\MessageResource;
use RefactorCircus\Dromedary\Mcp\Requests\Request;

final class CancelAnswerMcpRequest extends Request
{
    private ?MessageModel $resolvedAnswer = null;

    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('update', $this->answer());
    }

    protected function rules(): array
    {
        return ['answer' => ['required', 'string']];
    }

    protected function handle(array $validated): ResponseFactory
    {
        return (new MessageResource(app(CancelAnswerAction::class)->execute($this->answer())))->toStructuredResponse();
    }

    private function answer(): MessageModel
    {
        return $this->resolvedAnswer ??= MessageModel::query()->where('uuid', $this->get('answer'))->where('role', MessageRole::Assistant)->firstOrFail();
    }
}
