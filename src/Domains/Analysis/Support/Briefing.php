<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Analysis\Support;

use RefactorCircus\Dromedary\Domains\Knowledge\Support\Knowledge;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;

/**
 * What a run tells the analyst beyond its prompt: the query language, the
 * source's notes, and the knowledge picked for the question.
 */
final class Briefing
{
    public static function for(Source $source, string $guidance, Knowledge $knowledge): string
    {
        $lines = [
            "## This source: {$source->label}",
            $guidance,
        ];

        if (! $source->shareRows) {
            $lines[] = 'Rows of this source are not shared with you: you see column names, types and aggregates only.';
        }

        if ($source->notes !== '') {
            $lines[] = '';
            $lines[] = 'Notes: '.$source->notes;
        }

        if ($knowledge->notes !== []) {
            $lines[] = '';
            $lines[] = '## Table notes';

            foreach ($knowledge->notes as $note) {
                $lines[] = "- {$note->table_name}: {$note->note}";
            }
        }

        if ($knowledge->definitions !== []) {
            $lines[] = '';
            $lines[] = '## What terms mean here';

            foreach ($knowledge->definitions as $definition) {
                $lines[] = "- {$definition->term}: {$definition->meaning}".($definition->query === null ? '' : "\n  Query: {$definition->query}");
            }
        }

        if ($knowledge->queries !== []) {
            $lines[] = '';
            $lines[] = '## Queries known to be correct';

            foreach ($knowledge->queries as $query) {
                $lines[] = "- Question: {$query->question}\n  Query: {$query->query}";
            }
        }

        return implode("\n", $lines);
    }
}
