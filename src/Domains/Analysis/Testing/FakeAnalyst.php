<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Analysis\Testing;

use Closure;
use PHPUnit\Framework\Assert;
use RefactorCircus\Dromedary\Domains\Analysis\Contracts\Analyst;
use RefactorCircus\Dromedary\Domains\Conversation\Actions\SettleAnswerAction;
use RefactorCircus\Dromedary\Domains\Conversation\Enums\AnswerStatus;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;

/**
 * Stands in for the analyst in a host's tests: answers every question with
 * the scripted text, runs no agent and reads no source.
 *
 *     $analyst = Dromedary::fake('42 orders.');
 *     Dromedary::ask('shop', 'How many orders?');
 *     $analyst->assertAsked(fn (string $question, string $source) => $source === 'shop');
 */
final class FakeAnalyst implements Analyst
{
    /**
     * @var list<array{question: string, source: string}>
     */
    private array $asked = [];

    /**
     * @param  (Closure(string, string): string)|string  $answer  The answer to give, or a callback given the question and the source key.
     */
    public function __construct(private readonly Closure|string $answer = 'Fake answer.') {}

    public function answer(MessageModel $answer): void
    {
        $question = (string) $answer->question()?->content;
        $source = $answer->conversation->source;

        $this->asked[] = ['question' => $question, 'source' => $source];

        app(SettleAnswerAction::class)->execute(
            $answer,
            AnswerStatus::Answered,
            content: $this->answer instanceof Closure ? ($this->answer)($question, $source) : $this->answer,
        );
    }

    /**
     * @param  (Closure(string, string): bool)|null  $callback  Given the question and the source key.
     */
    public function assertAsked(?Closure $callback = null): void
    {
        $matching = array_filter($this->asked, fn (array $ask): bool => $callback === null || $callback($ask['question'], $ask['source']));

        Assert::assertNotEmpty($matching, 'No matching question was asked.');
    }

    public function assertNothingAsked(): void
    {
        Assert::assertSame([], $this->asked, 'Questions were asked.');
    }
}
