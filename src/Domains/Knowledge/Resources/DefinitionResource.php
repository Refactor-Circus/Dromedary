<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\DefinitionModel;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * What the business means by a term.
 *
 * @mixin DefinitionModel
 */
final class DefinitionResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->required(),
            'source' => $schema->string()->required(),
            'term' => $schema->string()->required(),
            'slug' => $schema->string()->required(),
            'meaning' => $schema->string()->required(),
            'query' => $schema->string()->nullable()->description('The query that implements the term, when there is one.')->required(),
            'updated_at' => $schema->string()->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var DefinitionModel $definition */
        $definition = $this->resource;

        return [
            'id' => $definition->uuid,
            'source' => $definition->source,
            'term' => $definition->term,
            'slug' => $definition->slug,
            'meaning' => $definition->meaning,
            'query' => $definition->query,
            'updated_at' => $definition->updated_at->toIso8601String(),
        ];
    }
}
