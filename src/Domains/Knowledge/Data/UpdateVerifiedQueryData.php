<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Data;

use RefactorCircus\Keystone\Data\Data;
use RefactorCircus\Keystone\Data\Missing;

/**
 * Input for UpdateVerifiedQueryAction: only the fields given change.
 */
final readonly class UpdateVerifiedQueryData extends Data
{
    public function __construct(
        public string|Missing $question = new Missing,
        public string|Missing $query = new Missing,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'question' => ['sometimes', 'string', 'max:4000'],
            'query' => ['sometimes', 'string', 'max:20000'],
        ];
    }
}
