<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Data;

use Illuminate\Validation\Rule;
use RefactorCircus\Dromedary\Domains\Source\Support\TimeRange;
use RefactorCircus\Keystone\Data\Data;

/**
 * Input for StoreChartAction.
 */
final readonly class StoreChartData extends Data
{
    /**
     * @param  array<string, mixed>  $spec
     * @param  string|null  $range  The period the chart shows by default, when its query takes one.
     */
    public function __construct(
        public string $source,
        public string $title,
        public array $spec,
        public string $query,
        public ?string $range = null,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'source' => ['required', 'string', 'max:64'],
            'title' => ['required', 'string', 'max:255'],
            'spec' => ['required', 'array'],
            'query' => ['required', 'string', 'max:20000'],
            'range' => ['sometimes', 'nullable', 'string', Rule::in(TimeRange::PRESETS)],
        ];
    }
}
