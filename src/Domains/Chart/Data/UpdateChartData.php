<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Data;

use Illuminate\Validation\Rule;
use RefactorCircus\Dromedary\Domains\Source\Support\TimeRange;
use RefactorCircus\Keystone\Data\Data;
use RefactorCircus\Keystone\Data\Missing;

/**
 * Input for UpdateChartAction: what is given changes, the rest stays.
 */
final readonly class UpdateChartData extends Data
{
    public function __construct(
        public string|Missing $title = new Missing,
        public string|Missing $range = new Missing,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'range' => ['sometimes', 'string', Rule::in(TimeRange::PRESETS)],
        ];
    }
}
