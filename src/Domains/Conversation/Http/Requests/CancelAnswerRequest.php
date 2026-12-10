<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Dromedary\Domains\Conversation\Actions\CancelAnswerAction;
use RefactorCircus\Dromedary\Domains\Conversation\Enums\MessageRole;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;
use RefactorCircus\Dromedary\Domains\Conversation\Resources\MessageResource;
use RefactorCircus\Dromedary\Http\Requests\Request;

final class CancelAnswerRequest extends Request
{
    private ?MessageModel $resolvedAnswer = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('update', $this->answer());
    }

    public function persist(): JsonResponse
    {
        return (new MessageResource(app(CancelAnswerAction::class)->execute($this->answer())))->response();
    }

    private function answer(): MessageModel
    {
        return $this->resolvedAnswer ??= MessageModel::query()->where('uuid', $this->route('answer'))->where('role', MessageRole::Assistant)->firstOrFail();
    }
}
