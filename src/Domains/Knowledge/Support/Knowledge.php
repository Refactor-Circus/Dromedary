<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Support;

use RefactorCircus\Dromedary\Domains\Knowledge\Models\DefinitionModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\TableNoteModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\VerifiedQueryModel;

/**
 * What the analyst is told about a source for one question.
 */
final readonly class Knowledge
{
    /**
     * @param  list<DefinitionModel>  $definitions
     * @param  list<TableNoteModel>  $notes
     * @param  list<VerifiedQueryModel>  $queries  Most relevant first.
     */
    public function __construct(
        public array $definitions = [],
        public array $notes = [],
        public array $queries = [],
    ) {}

    public function isEmpty(): bool
    {
        return $this->definitions === [] && $this->notes === [] && $this->queries === [];
    }
}
