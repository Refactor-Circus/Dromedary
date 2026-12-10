<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Data;

use Illuminate\Validation\Rule;
use RefactorCircus\Dromedary\Domains\Source\Support\TimeRange;
use RefactorCircus\Keystone\Data\Data;

/**
 * Input for ShowChartAction: the period to show the chart for, and whether
 * to run its query again now.
 */
final readonly class ShowChartData extends Data
{
    public function __construct(
        public ?string $range = null,
        public ?string $from = null,
        public ?string $to = null,
        public bool $fresh = false,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'range' => ['sometimes', 'nullable', 'string', Rule::in(TimeRange::PRESETS)],
            'from' => ['nullable', 'date', 'required_with:to'],
            'to' => ['nullable', 'date', 'required_with:from'],
            'fresh' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * The period asked for: two dates when both are given, else the named
     * range, else none.
     */
    public function window(): ?TimeRange
    {
        if ($this->from !== null && $this->to !== null) {
            return TimeRange::between($this->from, $this->to);
        }

        return $this->range === null ? null : TimeRange::preset($this->range);
    }
}
