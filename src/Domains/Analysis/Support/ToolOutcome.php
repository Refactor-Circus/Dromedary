<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Analysis\Support;

/**
 * What a tool call hands back: the text for the model, and the row count
 * kept on the step.
 */
final readonly class ToolOutcome
{
    public function __construct(
        public string $output,
        public ?int $rowCount = null,
    ) {}
}
