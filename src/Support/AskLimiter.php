<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Support;

use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Config\Repository;

/**
 * How many questions one person may ask per minute
 * (`dromedary.limits.asks_per_minute`): each one starts an analysis that
 * spends the model provider's tokens and the source's database time.
 */
final class AskLimiter
{
    public const string NAME = 'dromedary-ask';

    public function __construct(
        private readonly RateLimiter $limiter,
        private readonly Repository $config,
    ) {}

    public function perMinute(): int
    {
        $limit = $this->config->get('dromedary.limits.asks_per_minute');

        return is_numeric($limit) && (int) $limit > 0 ? (int) $limit : 10;
    }

    /**
     * Count one question for the user; false once they are over the limit.
     */
    public function attempt(?Authenticatable $user): bool
    {
        $key = self::NAME.':mcp:'.self::key($user);

        if ($this->limiter->tooManyAttempts($key, $this->perMinute())) {
            return false;
        }

        $this->limiter->hit($key, 60);

        return true;
    }

    public static function key(?Authenticatable $user): string
    {
        $id = $user?->getAuthIdentifier();

        return is_scalar($id) ? (string) $id : 'guest';
    }
}
