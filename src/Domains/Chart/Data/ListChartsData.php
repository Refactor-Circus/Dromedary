<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Data;

use RefactorCircus\Keystone\Data\Data;
use RefactorCircus\Keystone\Pagination\Pagination;

/**
 * Input for ListChartsAction.
 */
final readonly class ListChartsData extends Data
{
    public function __construct(
        public ?string $source = null,
        public int $perPage = 25,
        public ?string $cursor = null,
    ) {}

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
