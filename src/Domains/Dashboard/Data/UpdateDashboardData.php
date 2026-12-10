<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Data;

use RefactorCircus\Keystone\Data\Data;

/**
 * Input for UpdateDashboardAction.
 */
final readonly class UpdateDashboardData extends Data
{
    public function __construct(
        public string $name,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
        ];
    }
}
