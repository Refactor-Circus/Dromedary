<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\VerifiedQueryModel;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * A question and the query known to answer it.
 *
 * @mixin VerifiedQueryModel
 */
final class VerifiedQueryResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->required(),
            'source' => $schema->string()->required(),
            'question' => $schema->string()->required(),
            'query' => $schema->string()->required(),
            'updated_at' => $schema->string()->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var VerifiedQueryModel $query */
        $query = $this->resource;

        return [
            'id' => $query->uuid,
            'source' => $query->source,
            'question' => $query->question,
            'query' => $query->query,
            'updated_at' => $query->updated_at->toIso8601String(),
        ];
    }
}
