<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Data;

use RefactorCircus\Keystone\Data\Data;
use RefactorCircus\Keystone\Data\Missing;

/**
 * Input for UpdateDefinitionAction: only the fields given change.
 */
final readonly class UpdateDefinitionData extends Data
{
    public function __construct(
        public string|Missing $term = new Missing,
        public string|Missing $meaning = new Missing,
        public string|Missing|null $query = new Missing,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'term' => ['sometimes', 'string', 'max:255'],
            'meaning' => ['sometimes', 'string', 'max:5000'],
            'query' => ['sometimes', 'nullable', 'string', 'max:20000'],
        ];
    }
}
