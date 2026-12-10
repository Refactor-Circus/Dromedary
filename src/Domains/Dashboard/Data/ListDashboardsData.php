<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Data;

use RefactorCircus\Keystone\Data\Data;
use RefactorCircus\Keystone\Pagination\Pagination;

/**
 * Input for ListDashboardsAction: an optional source and the page to show.
 */
final readonly class ListDashboardsData extends Data
{
    public function __construct(
        public ?string $source = null,
        public int $perPage = 25,
        public ?string $cursor = null,
    ) {}

    /**
     * How the list pages; its tool states the same limits.
     */
    public static function pagination(): Pagination
    {
        return Pagination::cursor(default: 25);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'source' => ['sometimes', 'nullable', 'string', 'max:64'],
        ] + self::pagination()->rules();
    }
}
