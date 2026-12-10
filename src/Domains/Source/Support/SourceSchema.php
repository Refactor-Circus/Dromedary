<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Support;

/**
 * A source with the tables it offers.
 */
final readonly class SourceSchema
{
    /**
     * @param  list<TableSchema>  $tables
     */
    public function __construct(
        public Source $source,
        public string $language,
        public array $tables,
    ) {}
}
