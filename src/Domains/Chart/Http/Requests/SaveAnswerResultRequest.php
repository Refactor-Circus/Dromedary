<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Dromedary\Domains\Chart\Actions\SaveAnswerResultAction;
use RefactorCircus\Dromedary\Domains\Chart\Resources\ChartResource;
use RefactorCircus\Dromedary\Domains\Conversation\Enums\MessageRole;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;
use RefactorCircus\Dromedary\Http\Requests\Request;

final class SaveAnswerResultRequest extends Request
{
    private ?MessageModel $resolvedAnswer = null;

    /**
     * Whoever may see the answer and query its source: what is saved is seen
     * by everyone who may query that source.
     */
    public function authorize(): bool
    {
        return parent::authorize()
            && $this->allows('view', $this->answer())
            && $this->mayQuery($this->sourceNamed($this->answer()->conversation->source));
    }

    public function persist(): JsonResponse
    {
        return (new ChartResource(app(SaveAnswerResultAction::class)->execute($this->answer(), $this->user())))->response()->setStatusCode(201);
    }

    private function answer(): MessageModel
    {
        return $this->resolvedAnswer ??= MessageModel::query()->where('uuid', $this->route('answer'))->where('role', MessageRole::Assistant)->firstOrFail();
    }
}
