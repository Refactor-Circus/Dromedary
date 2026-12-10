<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Analysis\Services;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Laravel\Ai\Messages\AssistantMessage;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Messages\UserMessage;
use RefactorCircus\Dromedary\Domains\Analysis\Agents\AnalystAgent;
use RefactorCircus\Dromedary\Domains\Analysis\Contracts\Analyst;
use RefactorCircus\Dromedary\Domains\Analysis\Support\Briefing;
use RefactorCircus\Dromedary\Domains\Analysis\Support\RunState;
use RefactorCircus\Dromedary\Domains\Conversation\Actions\SettleAnswerAction;
use RefactorCircus\Dromedary\Domains\Conversation\Enums\AnswerStatus;
use RefactorCircus\Dromedary\Domains\Conversation\Enums\MessageRole;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Contracts\Retriever;
use RefactorCircus\Dromedary\Domains\Source\Services\Engines;
use RefactorCircus\Dromedary\Domains\Source\Services\SourceRegistry;
use Throwable;

/**
 * Runs the analyst agent for one answer, under the run's limits.
 */
final class AgentAnalyst implements Analyst
{
    public function __construct(
        private readonly SourceRegistry $sources,
        private readonly Engines $engines,
        private readonly Retriever $retriever,
        private readonly SettleAnswerAction $settle,
        private readonly Repository $config,
        private readonly ExceptionHandler $exceptions,
    ) {}

    public function answer(MessageModel $answer): void
    {
        if (! $answer->isAnswer() || $answer->status !== AnswerStatus::Pending) {
            return;
        }

        /** @var MessageModel $answer */
        $answer = $this->settle->execute($answer, AnswerStatus::Running);

        if ($answer->status !== AnswerStatus::Running) {
            return;
        }

        try {
            $this->run($answer);
        } catch (Throwable $exception) {
            // The failure is the answer's, never the queue's: a retry would
            // spend the provider's tokens again on the same question.
            $this->exceptions->report($exception);

            $this->settle->execute($answer, AnswerStatus::Failed, failure: 'The analysis failed: '.$exception->getMessage());
        }
    }

    private function run(MessageModel $answer): void
    {
        $question = $answer->question();
        $source = $this->sources->find($answer->conversation->source);

        $run = new RunState(
            $source,
            $answer,
            $this->limit('max_steps', 15),
            CarbonImmutable::now()->addSeconds($this->limit('deadline_seconds', 180)),
        );

        $briefing = Briefing::for(
            $source,
            $this->engines->for($source)->guidance($source),
            $this->retriever->for($source, (string) $question?->content),
        );

        $response = (new AnalystAgent($run, $briefing))
            ->withMessages($this->history($answer, $question))
            ->prompt((string) $question?->content);

        $usage = ['input_tokens' => $response->usage->inputTokens, 'output_tokens' => $response->usage->outputTokens, 'steps' => $run->steps];

        if ($run->cancelled) {
            return;
        }

        if ($run->stopped !== null) {
            $this->settle->execute($answer, AnswerStatus::Failed, failure: $run->stopped, usage: $usage);

            return;
        }

        if (trim($response->text) === '') {
            $this->settle->execute($answer, AnswerStatus::Failed, usage: $usage, failure: $run->steps >= $run->maxSteps
                ? "The analysis used all {$run->maxSteps} of its steps without reaching an answer."
                : 'The analysis ended without an answer.');

            return;
        }

        $this->settle->execute($answer, AnswerStatus::Answered, content: $response->text, usage: $usage);
    }

    /**
     * The conversation before this question: earlier questions and the
     * answers that were given, oldest first, the last twenty.
     *
     * @return list<Message>
     */
    private function history(MessageModel $answer, ?MessageModel $question): array
    {
        $earlier = MessageModel::query()
            ->where('conversation_id', $answer->conversation_id)
            ->where('id', '<', $question === null ? $answer->id : $question->id)
            ->orderByDesc('id')
            ->limit(20)
            ->get()
            ->reverse();

        $messages = [];

        foreach ($earlier as $message) {
            if ($message->content === null || $message->content === '') {
                continue;
            }

            if ($message->role === MessageRole::User) {
                $messages[] = new UserMessage($message->content);
            } elseif ($message->status === AnswerStatus::Answered) {
                $messages[] = new AssistantMessage($message->content);
            }
        }

        return $messages;
    }

    private function limit(string $key, int $default): int
    {
        $value = $this->config->get('dromedary.limits.'.$key);

        return is_numeric($value) && (int) $value > 0 ? (int) $value : $default;
    }
}
