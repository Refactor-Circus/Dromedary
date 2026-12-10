<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Data;

use RefactorCircus\Keystone\Data\Data;

/**
 * Input for CreateTableNoteAction.
 */
final readonly class CreateTableNoteData extends Data
{
    public function __construct(
        public string $table,
        public string $note,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'table' => ['required', 'string', 'max:255'],
            'note' => ['required', 'string', 'max:5000'],
        ];
    }
}
