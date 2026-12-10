<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Support;

/**
 * Whether a SQL statement selects nothing but aggregates (`COUNT`, `SUM`, `AVG`,
 * `MIN`, `MAX`), so its result holds no row of the source. Used for sources
 * whose rows may not be sent to the model provider. It errs towards "no".
 */
final class AggregateOnly
{
    public static function matches(string $statement): bool
    {
        $statement = trim((string) preg_replace('/\s+/', ' ', $statement));

        if (preg_match('/^select\s+(.*?)\s+from\s/i', $statement, $match) !== 1 || preg_match('/\bgroup\s+by\b|\bunion\b|\bover\s*\(/i', $statement) === 1) {
            return false;
        }

        foreach (self::items($match[1]) as $item) {
            if (preg_match('/^(count|sum|avg|min|max)\s*\([^()]*\)(\s+(as\s+)?["`]?\w+["`]?)?$/i', trim($item)) !== 1) {
                return false;
            }
        }

        return true;
    }

    /**
     * The select list split at its top-level commas.
     *
     * @return list<string>
     */
    private static function items(string $list): array
    {
        $items = [];
        $depth = 0;
        $current = '';

        foreach (str_split($list) as $char) {
            if ($char === '(') {
                $depth++;
            } elseif ($char === ')') {
                $depth--;
            }

            if ($char === ',' && $depth === 0) {
                $items[] = $current;
                $current = '';

                continue;
            }

            $current .= $char;
        }

        $items[] = $current;

        return $items;
    }
}
