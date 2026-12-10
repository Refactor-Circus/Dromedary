<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Factory as Auth;
use RefactorCircus\Dromedary\Domains\Analysis\Contracts\Analyst;
use RefactorCircus\Dromedary\Domains\Analysis\Testing\FakeAnalyst;
use RefactorCircus\Dromedary\Domains\Conversation\Actions\AskQuestionAction;
use RefactorCircus\Dromedary\Domains\Conversation\Data\AskQuestionData;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;
use RefactorCircus\Dromedary\Domains\Source\Services\SourceRegistry;

/**
 * Dromedary's entry point for application code.
 */
class Dromedary
{
    /**
     * Ask a question about a source, as the given user or the signed-in one.
     * Answers at once with the pending answer; the analysis runs on the
     * queue. Input is validated as the API's is.
     *
     *     $answer = Dromedary::ask('shop', 'Which product line grew fastest last quarter?');
     */
    public function ask(string $source, string $question, ?Authenticatable $user = null, ?string $conversation = null): MessageModel
    {
        /** @var MessageModel $answer */
        $answer = app(AskQuestionAction::class)->execute(
            AskQuestionData::from(['source' => $source, 'question' => $question, 'conversation' => $conversation]),
            $user ?? app(Auth::class)->guard()->user(),
        );

        return $answer;
    }

    /**
     * The data sources of `dromedary.sources`.
     */
    public function sources(): SourceRegistry
    {
        return app(SourceRegistry::class);
    }

    /**
     * Answer every question with scripted text for the rest of the test,
     * running no agent.
     *
     * @param  (Closure(string, string): string)|string  $answer
     */
    public function fake(Closure|string $answer = 'Fake answer.'): FakeAnalyst
    {
        $fake = new FakeAnalyst($answer);

        app()->instance(Analyst::class, $fake);

        return $fake;
    }
}
