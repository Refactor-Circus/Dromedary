<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Dromedary\Domains\Chart\Actions\SaveAnswerResultAction;
use RefactorCircus\Dromedary\Domains\Chart\Resources\ChartResource;
use RefactorCircus\Dromedary\Domains\Conversation\Enums\MessageRole;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;
use RefactorCircus\Dromedary\Mcp\Requests\Request;

final class SaveAnswerResultMcpRequest extends Request
{
    private ?MessageModel $resolvedAnswer = null;

    protected function authorize(): bool
    {
        return parent::authorize()
            && $this->allows('view', $this->answer())
            && $this->mayQuery($this->sourceNamed($this->answer()->conversation->source));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return ['answer' => ['required', 'string']];
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    protected function handle(array $validated): ResponseFactory
    {
        return (new ChartResource(app(SaveAnswerResultAction::class)->execute($this->answer(), $this->user())))->toStructuredResponse();
    }

    private function answer(): MessageModel
    {
        return $this->resolvedAnswer ??= MessageModel::query()->where('uuid', $this->get('answer'))->where('role', MessageRole::Assistant)->firstOrFail();
    }
}
