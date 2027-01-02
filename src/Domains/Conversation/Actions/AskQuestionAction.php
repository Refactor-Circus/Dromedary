<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Dromedary\Domains\Conversation\Data\AskQuestionData;
use RefactorCircus\Dromedary\Domains\Conversation\Enums\AnswerStatus;
use RefactorCircus\Dromedary\Domains\Conversation\Enums\MessageRole;
use RefactorCircus\Dromedary\Domains\Conversation\Events\QuestionAskedActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Events\QuestionAskingActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Events\QuestionAskingFailedActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Models\ConversationModel;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;
use RefactorCircus\Dromedary\Domains\Source\Services\SourceAccess;
use RefactorCircus\Dromedary\Domains\Source\Services\SourceRegistry;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Ask a question about a source. Stores the question and a pending answer; the analysis starts once this commits, from the finished event.
 */
final class AskQuestionAction extends Action
{
    public function __construct(
        private readonly SourceRegistry $sources,
        private readonly SourceAccess $access,
    ) {}

    protected function handle(AskQuestionData $data, ?Authenticatable $user = null): MessageModel
    {
        QuestionAskingActionEvent::dispatch($data);

        try {
            $result = DB::transaction(fn (): MessageModel => $this->perform($data, $user));
        } catch (Throwable $exception) {
            QuestionAskingFailedActionEvent::dispatch($exception, $data);

            throw $exception;
        }

        QuestionAskedActionEvent::dispatch($result);

        return $result;
    }

    private function perform(AskQuestionData $data, ?Authenticatable $user = null): MessageModel
    {
        if (! $this->sources->has($data->source)) {
            throw ValidationException::withMessages(['source' => "No data source [{$data->source}] is configured."]);
        }

        if (! $this->access->allows($user, $this->sources->find($data->source))) {
            throw ValidationException::withMessages(['source' => "You may not query the data source [{$data->source}]."]);
        }

        $owner = $user instanceof Model ? $user : null;
        $conversation = $data->conversation === null
            ? $this->start($data, $owner)
            : $this->continue($data, $data->conversation, $owner);

        MessageModel::query()->create([
            'conversation_id' => $conversation->id,
            'role' => MessageRole::User,
            'content' => $data->question,
        ]);

        $conversation->touch();

        return MessageModel::query()->create([
            'conversation_id' => $conversation->id,
            'role' => MessageRole::Assistant,
            'status' => AnswerStatus::Pending,
        ]);
    }

    private function start(AskQuestionData $data, ?Model $owner): ConversationModel
    {
        return ConversationModel::query()->create([
            'user_type' => $owner?->getMorphClass(),
            'user_id' => $owner === null ? null : (string) $owner->getKey(),
            'source' => $data->source,
            'title' => Str::limit(trim((string) preg_replace('/\s+/', ' ', $data->question)), 80, ''),
        ]);
    }

    private function continue(AskQuestionData $data, string $uuid, ?Model $owner): ConversationModel
    {
        $conversation = ConversationModel::query()->where('uuid', $uuid)->first();

        if ($conversation === null || ($owner !== null && ! $conversation->ownedBy($owner))) {
            throw ValidationException::withMessages(['conversation' => 'That conversation is not one of yours.']);
        }

        if ($conversation->source !== $data->source) {
            throw ValidationException::withMessages(['conversation' => "That conversation is about [{$conversation->source}], not [{$data->source}]."]);
        }

        return $conversation;
    }
}
