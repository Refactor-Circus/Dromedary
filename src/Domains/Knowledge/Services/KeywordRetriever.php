<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Services;

use Illuminate\Contracts\Config\Repository;
use RefactorCircus\Dromedary\Domains\Knowledge\Contracts\Retriever;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\DefinitionModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\TableNoteModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\VerifiedQueryModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Support\Knowledge;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;

/**
 * Every definition and table note of the source while they fit the budget
 * (`limits.knowledge_bytes`), then the verified queries that share the most
 * words with the question, most relevant first, in what is left.
 */
final class KeywordRetriever implements Retriever
{
    /**
     * Words too common to say anything about a question.
     *
     * @var list<string>
     */
    private const array STOP = [
        'the', 'and', 'for', 'are', 'was', 'were', 'what', 'which', 'who', 'how', 'many', 'much', 'our', 'with',
        'from', 'that', 'this', 'did', 'does', 'have', 'has', 'had', 'per', 'all', 'any', 'show', 'give', 'list',
    ];

    public function __construct(private readonly Repository $config) {}

    public function for(Source $source, string $question): Knowledge
    {
        $budget = $this->config->get('dromedary.limits.knowledge_bytes');
        $left = is_numeric($budget) && (int) $budget > 0 ? (int) $budget : 8192;

        $definitions = [];

        foreach (DefinitionModel::query()->where('source', $source->key)->orderBy('term')->get() as $definition) {
            $size = strlen($definition->term.$definition->meaning.($definition->query ?? ''));

            if ($size > $left) {
                break;
            }

            $left -= $size;
            $definitions[] = $definition;
        }

        $notes = [];

        foreach (TableNoteModel::query()->where('source', $source->key)->orderBy('table_name')->get() as $note) {
            $size = strlen($note->table_name.$note->note);

            if ($size > $left) {
                break;
            }

            $left -= $size;
            $notes[] = $note;
        }

        $words = $this->words($question);
        $ranked = [];

        foreach (VerifiedQueryModel::query()->where('source', $source->key)->orderByDesc('id')->get() as $query) {
            $score = count(array_intersect($words, $this->words($query->question)));

            if ($score > 0) {
                $ranked[] = [$score, $query];
            }
        }

        // Stable: equal scores keep newest first.
        usort($ranked, fn (array $a, array $b): int => $b[0] <=> $a[0]);

        $queries = [];

        foreach ($ranked as [, $query]) {
            $size = strlen($query->question.$query->query);

            if ($size > $left) {
                continue;
            }

            $left -= $size;
            $queries[] = $query;
        }

        return new Knowledge($definitions, $notes, $queries);
    }

    /**
     * @return list<string>
     */
    private function words(string $text): array
    {
        $words = preg_split('/[^a-z0-9]+/', strtolower($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(array_filter(
            $words,
            fn (string $word): bool => strlen($word) > 2 && ! in_array($word, self::STOP, true),
        )));
    }
}
