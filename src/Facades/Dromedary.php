<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Facades;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Facade;
use RefactorCircus\Dromedary\Domains\Analysis\Testing\FakeAnalyst;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;
use RefactorCircus\Dromedary\Domains\Source\Services\SourceRegistry;

/**
 * @method static MessageModel ask(string $source, string $question, ?Authenticatable $user = null, ?string $conversation = null)
 * @method static SourceRegistry sources()
 * @method static FakeAnalyst fake(Closure|string $answer = 'Fake answer.')
 *
 * @see \RefactorCircus\Dromedary\Dromedary
 */
class Dromedary extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \RefactorCircus\Dromedary\Dromedary::class;
    }
}
