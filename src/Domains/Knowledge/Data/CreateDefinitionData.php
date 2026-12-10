<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Data;

use RefactorCircus\Keystone\Data\Data;

/**
 * Input for CreateDefinitionAction.
 */
final readonly class CreateDefinitionData extends Data
{
    public function __construct(
        public string $term,
        public string $meaning,
        public ?string $query = null,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'term' => ['required', 'string', 'max:255'],
            'meaning' => ['required', 'string', 'max:5000'],
            'query' => ['sometimes', 'nullable', 'string', 'max:20000'],
        ];
    }
}
