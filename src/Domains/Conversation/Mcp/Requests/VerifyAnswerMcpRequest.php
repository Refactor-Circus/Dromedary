<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Dromedary\Domains\Conversation\Actions\VerifyAnswerAction;
use RefactorCircus\Dromedary\Domains\Conversation\Enums\MessageRole;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\VerifiedQueryResource;
use RefactorCircus\Dromedary\Mcp\Requests\Request;

final class VerifyAnswerMcpRequest extends Request
{
    private ?MessageModel $resolvedAnswer = null;

    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('verify', $this->answer());
    }

    protected function rules(): array
    {
        return ['answer' => ['required', 'string']];
    }

    protected function handle(array $validated): ResponseFactory
    {
        return (new VerifiedQueryResource(app(VerifyAnswerAction::class)->execute($this->answer())))->toStructuredResponse();
    }

    private function answer(): MessageModel
    {
        return $this->resolvedAnswer ??= MessageModel::query()->where('uuid', $this->get('answer'))->where('role', MessageRole::Assistant)->firstOrFail();
    }
}
