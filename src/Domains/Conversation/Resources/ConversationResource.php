<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Dromedary\Domains\Conversation\Models\ConversationModel;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * A conversation, with its messages when one is shown.
 *
 * @mixin ConversationModel
 */
final class ConversationResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->required(),
            'source' => $schema->string()->required(),
            'title' => $schema->string()->required(),
            'created_at' => $schema->string()->required(),
            'updated_at' => $schema->string()->required(),
            'messages' => $schema->array()->items($schema->object(MessageResource::schema($schema)))->description('Oldest first. When one conversation is shown.'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var ConversationModel $conversation */
        $conversation = $this->resource;

        return [
            'id' => $conversation->uuid,
            'source' => $conversation->source,
            'title' => $conversation->title,
            'created_at' => $conversation->created_at->toIso8601String(),
            'updated_at' => $conversation->updated_at->toIso8601String(),
            'messages' => $this->whenLoaded('messages', fn (): array => MessageResource::collection($conversation->messages)->resolve($request)),
        ];
    }
}
