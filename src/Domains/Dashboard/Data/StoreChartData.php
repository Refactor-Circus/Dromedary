<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Data;

use RefactorCircus\Keystone\Data\Data;

/**
 * Input for StoreChartAction: a chart the analyst rendered.
 */
final readonly class StoreChartData extends Data
{
    /**
     * @param  array<string, mixed>  $spec
     */
    public function __construct(
        public string $source,
        public string $title,
        public array $spec,
        public string $query,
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
        ];
    }
}
