<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Contracts;

use RefactorCircus\Dromedary\Domains\Knowledge\Support\Knowledge;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;

/**
 * Picks the knowledge worth telling the analyst for one question. Bind your
 * own to rank verified queries another way, such as by embeddings.
 */
interface Retriever
{
    public function for(Source $source, string $question): Knowledge;
}
