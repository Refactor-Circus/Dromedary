<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Data;

use RefactorCircus\Keystone\Data\Data;

/**
 * Input for AskQuestionAction: the source to ask, the question, and the conversation to continue (a new one is started without it).
 */
final readonly class AskQuestionData extends Data
{
    public function __construct(
        public string $source,
        public string $question,
        public ?string $conversation = null,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'source' => ['required', 'string', 'max:64'],
            'question' => ['required', 'string', 'max:4000'],
            'conversation' => ['sometimes', 'nullable', 'uuid'],
        ];
    }
}
