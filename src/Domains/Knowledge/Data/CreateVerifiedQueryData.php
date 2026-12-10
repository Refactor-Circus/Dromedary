<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Data;

use RefactorCircus\Keystone\Data\Data;

/**
 * Input for CreateVerifiedQueryAction.
 */
final readonly class CreateVerifiedQueryData extends Data
{
    public function __construct(
        public string $question,
        public string $query,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'question' => ['required', 'string', 'max:4000'],
            'query' => ['required', 'string', 'max:20000'],
        ];
    }
}
