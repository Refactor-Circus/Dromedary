<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;
use RefactorCircus\Dromedary\Domains\Dashboard\Resources\ChartResource;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * A question or an answer. An answer carries its status and, when loaded, its steps and charts.
 *
 * @mixin MessageModel
 */
final class MessageResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->required(),
            'role' => $schema->string()->enum(['user', 'assistant'])->required(),
            'content' => $schema->string()->nullable()->description('The question, or the written analysis once answered.')->required(),
            'status' => $schema->string()->nullable()->description('Answers only: pending, running, answered, failed or cancelled. Poll until it is one of the last three.')->required(),
            'failure' => $schema->string()->nullable()->required(),
            'verified' => $schema->boolean()->description('Whether the answer was marked correct.')->required(),
            'usage' => $schema->object()->nullable()->description('input_tokens, output_tokens and steps of the analysis.')->required(),
            'created_at' => $schema->string()->required(),
            'conversation' => $schema->string()->description('The conversation id. When the answer is shown.'),
            'steps' => $schema->array()->items($schema->object(StepResource::schema($schema)))->description('When loaded.'),
            'charts' => $schema->array()->items($schema->object(ChartResource::schema($schema)))->description('When loaded.'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var MessageModel $message */
        $message = $this->resource;

        return [
            'id' => $message->uuid,
            'role' => $message->role->value,
            'content' => $message->content,
            'status' => $message->status?->value,
            'failure' => $message->failure,
            'verified' => $message->verified_at !== null,
            'usage' => $message->usage,
            'created_at' => $message->created_at->toIso8601String(),
            'conversation' => $this->whenLoaded('conversation', fn (): string => $message->conversation->uuid),
            'steps' => $this->whenLoaded('steps', fn (): array => StepResource::collection($message->steps)->resolve($request)),
            'charts' => $this->whenLoaded('charts', fn (): array => ChartResource::collection($message->charts)->resolve($request)),
        ];
    }
}
