<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Data;

use RefactorCircus\Keystone\Data\Data;

/**
 * Input for RecordStepAction: one tool call of an analysis. Never its result rows.
 */
final readonly class RecordStepData extends Data
{
    public function __construct(
        public string $tool,
        public ?string $input = null,
        public ?int $rowCount = null,
        public ?int $durationMs = null,
        public ?string $error = null,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'tool' => ['required', 'string', 'max:64'],
            'input' => ['sometimes', 'nullable', 'string'],
            'row_count' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'duration_ms' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'error' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
