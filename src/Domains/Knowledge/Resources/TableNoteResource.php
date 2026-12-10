<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\TableNoteModel;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * A note about one table of a source.
 *
 * @mixin TableNoteModel
 */
final class TableNoteResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->required(),
            'source' => $schema->string()->required(),
            'table' => $schema->string()->required(),
            'note' => $schema->string()->required(),
            'updated_at' => $schema->string()->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var TableNoteModel $note */
        $note = $this->resource;

        return [
            'id' => $note->uuid,
            'source' => $note->source,
            'table' => $note->table_name,
            'note' => $note->note,
            'updated_at' => $note->updated_at->toIso8601String(),
        ];
    }
}
