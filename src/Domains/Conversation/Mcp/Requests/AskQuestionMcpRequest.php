<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Mcp\Requests;

use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Dromedary\Domains\Conversation\Actions\AskQuestionAction;
use RefactorCircus\Dromedary\Domains\Conversation\Data\AskQuestionData;
use RefactorCircus\Dromedary\Domains\Conversation\Models\ConversationModel;
use RefactorCircus\Dromedary\Domains\Conversation\Resources\MessageResource;
use RefactorCircus\Dromedary\Mcp\Requests\Request;
use RefactorCircus\Dromedary\Support\AskLimiter;

final class AskQuestionMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('create', ConversationModel::class);
    }

    protected function rules(): array
    {
        return AskQuestionData::rules();
    }

    protected function handle(array $validated): Response|ResponseFactory
    {
        if (! app(AskLimiter::class)->attempt($this->user())) {
            return Response::error('Too many questions; wait a minute and ask again.');
        }

        return (new MessageResource(app(AskQuestionAction::class)->execute(AskQuestionData::fromValidated($validated), $this->user())->load('conversation')))->toStructuredResponse();
    }
}
