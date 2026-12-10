<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Dromedary\Domains\Conversation\Actions\AskQuestionAction;
use RefactorCircus\Dromedary\Domains\Conversation\Data\AskQuestionData;
use RefactorCircus\Dromedary\Domains\Conversation\Models\ConversationModel;
use RefactorCircus\Dromedary\Domains\Conversation\Resources\MessageResource;
use RefactorCircus\Dromedary\Http\Requests\Request;

final class StoreConversationRequest extends Request
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('create', ConversationModel::class);
    }

    public function rules(): array
    {
        return AskQuestionData::rules();
    }

    public function persist(): JsonResponse
    {
        return (new MessageResource(app(AskQuestionAction::class)->execute(AskQuestionData::fromValidated($this->validated()), $this->user())->load('conversation')))->response()->setStatusCode(202);
    }
}
