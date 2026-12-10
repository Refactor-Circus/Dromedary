<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Data;

use RefactorCircus\Keystone\Data\Data;

/**
 * Input for PinChartAction: the chart to pin, by its uuid.
 */
final readonly class PinChartData extends Data
{
    public function __construct(
        public string $chart,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'chart' => ['required', 'uuid'],
        ];
    }
}
