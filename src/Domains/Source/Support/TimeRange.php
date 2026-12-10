<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Validation\ValidationException;

/**
 * The period a query's `from` and `to` parameters stand for. `to` is
 * exclusive. A range is a named one, which moves with the clock, or two
 * dates someone picked.
 */
final readonly class TimeRange
{
    /**
     * The named ranges, in the order they are offered.
     *
     * @var list<string>
     */
    public const array PRESETS = [
        'today', 'yesterday', 'last_7_days', 'last_30_days', 'last_90_days', 'last_12_months',
        'this_month', 'last_month', 'this_year', 'all_time',
    ];

    public const string DEFAULT = 'last_30_days';

    public function __construct(
        public CarbonImmutable $from,
        public CarbonImmutable $to,
        public ?string $preset = null,
    ) {}

    public static function known(?string $preset): bool
    {
        return $preset !== null && in_array($preset, self::PRESETS, true);
    }

    /**
     * A named range as of now, in the application's time zone; a validation
     * error keyed `range` for a name there is none of.
     */
    public static function preset(string $preset, ?DateTimeInterface $now = null): self
    {
        $now = $now === null ? CarbonImmutable::now() : CarbonImmutable::instance($now);
        $today = $now->startOfDay();
        $tomorrow = $today->addDay();

        [$from, $to] = match ($preset) {
            'today' => [$today, $tomorrow],
            'yesterday' => [$today->subDay(), $today],
            'last_7_days' => [$tomorrow->subDays(7), $tomorrow],
            'last_30_days' => [$tomorrow->subDays(30), $tomorrow],
            'last_90_days' => [$tomorrow->subDays(90), $tomorrow],
            'last_12_months' => [$tomorrow->subMonthsNoOverflow(12), $tomorrow],
            'this_month' => [$today->startOfMonth(), $tomorrow],
            'last_month' => [$today->startOfMonth()->subMonthNoOverflow(), $today->startOfMonth()],
            'this_year' => [$today->startOfYear(), $tomorrow],
            'all_time' => [CarbonImmutable::create(1970, 1, 1, 0, 0, 0, $now->getTimezone()) ?? $today, $tomorrow],
            default => throw ValidationException::withMessages(['range' => "There is no range [{$preset}]. Use one of: ".implode(', ', self::PRESETS).'.']),
        };

        return new self($from, $to, $preset);
    }

    /**
     * From the start of one day to the end of another, both included; a
     * validation error keyed `to` when they are the wrong way round.
     */
    public static function between(DateTimeInterface|string $from, DateTimeInterface|string $to): self
    {
        $from = CarbonImmutable::parse($from)->startOfDay();
        $to = CarbonImmutable::parse($to)->startOfDay()->addDay();

        if ($to->lessThanOrEqualTo($from)) {
            throw ValidationException::withMessages(['to' => 'The range must end on or after the day it starts.']);
        }

        return new self($from, $to);
    }

    /**
     * @return array{range: string|null, from: string, to: string}
     */
    public function toArray(): array
    {
        return ['range' => $this->preset, 'from' => $this->from->toIso8601String(), 'to' => $this->to->toIso8601String()];
    }

    /**
     * What tells two ranges apart in a cache key.
     */
    public function key(): string
    {
        return $this->preset ?? $this->from->getTimestamp().'-'.$this->to->getTimestamp();
    }
}
