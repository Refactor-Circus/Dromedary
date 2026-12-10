<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Data;

use RefactorCircus\Keystone\Data\Data;

/**
 * Input for UpdateTableNoteAction: only the fields given change.
 */
final readonly class UpdateTableNoteData extends Data
{
    public function __construct(
        public string $note,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'note' => ['required', 'string', 'max:5000'],
        ];
    }
}
