<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Dromedary\Domains\Conversation\Actions\VerifyAnswerAction;
use RefactorCircus\Dromedary\Domains\Conversation\Enums\MessageRole;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\VerifiedQueryResource;
use RefactorCircus\Dromedary\Http\Requests\Request;

final class VerifyAnswerRequest extends Request
{
    private ?MessageModel $resolvedAnswer = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('verify', $this->answer());
    }

    public function persist(): JsonResponse
    {
        return (new VerifiedQueryResource(app(VerifyAnswerAction::class)->execute($this->answer())))->response()->setStatusCode(201);
    }

    private function answer(): MessageModel
    {
        return $this->resolvedAnswer ??= MessageModel::query()->where('uuid', $this->route('answer'))->where('role', MessageRole::Assistant)->firstOrFail();
    }
}
