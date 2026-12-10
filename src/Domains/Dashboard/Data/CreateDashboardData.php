<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Data;

use RefactorCircus\Keystone\Data\Data;

/**
 * Input for CreateDashboardAction.
 */
final readonly class CreateDashboardData extends Data
{
    public function __construct(
        public string $source,
        public string $name,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'source' => ['required', 'string', 'max:64'],
            'name' => ['required', 'string', 'max:255'],
        ];
    }
}
