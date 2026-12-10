<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Services;

use Illuminate\Support\Str;
use RefactorCircus\Dromedary\Domains\Source\Exceptions\QueryRejectedException;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;

/**
 * Accepts an ES|QL query only when it reads the indices the source lists,
 * with commands from a fixed list, and names no hidden field.
 *
 * ES|QL cannot write, so this guard is about reach: which indices a query
 * reads, and whether it calls anything beyond them (inference endpoints,
 * enrich policies, other clusters). Commands are allowed by name, so one
 * Elasticsearch adds later is refused until it is listed here. It is a
 * tokenizer, not a parser, and errs towards refusing. The lock that cannot
 * be argued with is the API key: give it `read` on these indices only.
 */
final class EsqlGuard
{
    /**
     * The commands a query may use after `FROM`.
     *
     * @var list<string>
     */
    private const array COMMANDS = [
        'where', 'eval', 'stats', 'inline', 'inlinestats', 'sort', 'limit', 'keep', 'drop', 'rename',
        'dissect', 'grok', 'mv_expand', 'sample', 'change_point', 'lookup',
    ];

    /**
     * Functions that search every field by a query string, so a hidden field
     * could be probed without being named.
     *
     * @var list<string>
     */
    private const array UNSCOPED_SEARCH = ['qstr', 'kql'];

    public function check(Source $source, string $query): string
    {
        [$statement, $bare] = $this->scan($query);

        $statement = trim($statement);

        if (trim($bare) === '') {
            throw QueryRejectedException::because('the query is empty.');
        }

        if (str_contains($bare, ';')) {
            throw QueryRejectedException::because('only one query may be run at a time, and settings may not be changed.');
        }

        $commands = array_map(trim(...), explode('|', $bare));

        $this->checkFrom($source, array_shift($commands));

        foreach ($commands as $command) {
            $this->checkCommand($source, $command);
        }

        $this->checkFields($source, $commands);

        return $statement;
    }

    /**
     * The pipeline's commands, lower-case, strings emptied: for callers that
     * reason about a statement this guard already accepted.
     *
     * @return list<string>
     */
    public function commands(string $statement): array
    {
        return array_map(fn (string $command): string => strtolower(trim($command)), explode('|', $this->scan($statement)[1]));
    }

    private function checkFrom(Source $source, string $command): void
    {
        if (preg_match('/^from\s+(.+?)(\s+metadata\s+[\w\s,]+)?$/is', $command, $match) !== 1) {
            throw QueryRejectedException::because('an ES|QL query must start with FROM and an index this source offers.');
        }

        foreach (explode(',', $match[1]) as $index) {
            $this->checkIndex($source, trim($index));
        }
    }

    private function checkCommand(Source $source, string $command): void
    {
        $name = strtolower((string) strtok($command, " \t\n\r("));

        if (! in_array($name, self::COMMANDS, true)) {
            throw QueryRejectedException::because("the command [{$name}] is not allowed. Use WHERE, EVAL, STATS, SORT, LIMIT, KEEP, DROP, RENAME, DISSECT, GROK, MV_EXPAND, SAMPLE, CHANGE_POINT or LOOKUP JOIN.");
        }

        if ($name === 'inline' && preg_match('/^inline\s+stats\b/i', $command) !== 1) {
            throw QueryRejectedException::because('the command [inline] is not allowed.');
        }

        if ($name === 'lookup') {
            if (preg_match('/^lookup\s+join\s+(\S+)\s+on\b/i', $command, $match) !== 1) {
                throw QueryRejectedException::because('LOOKUP is only allowed as LOOKUP JOIN <index> ON <field>.');
            }

            $this->checkIndex($source, $match[1]);
        }
    }

    /**
     * An index, alias or pattern is readable when the source lists it, or
     * when it is one name that a listed pattern covers.
     */
    private function checkIndex(Source $source, string $index): void
    {
        if (preg_match('/^[a-z0-9_*][a-z0-9_.*\-]*$/i', $index) !== 1) {
            throw QueryRejectedException::because("[{$index}] is not a plain index name. Remote clusters, date math, exclusions, quoted names and subqueries are not allowed.");
        }

        $index = strtolower($index);

        if (! in_array($index, $source->except, true)) {
            foreach ($source->only as $offered) {
                if ($index === $offered || (! str_contains($index, '*') && Str::is($offered, $index))) {
                    return;
                }
            }
        }

        throw QueryRejectedException::because("this source does not offer the index [{$index}]. It offers: ".implode(', ', $source->only).'.');
    }

    /**
     * No command may name a hidden field. Index names are not fields, so
     * `FROM` and the index of a `LOOKUP JOIN` are left out: an index called
     * `email-2026` is not the hidden field `email`.
     *
     * @param  list<string>  $commands  The commands after `FROM`, strings emptied.
     */
    private function checkFields(Source $source, array $commands): void
    {
        if ($source->hiddenColumns === []) {
            return;
        }

        $bare = implode(' | ', array_map(
            fn (string $command): string => (string) preg_replace('/^lookup\s+join\s+\S+/i', '', $command),
            $commands,
        ));

        // A search of every field could probe a hidden one without naming
        // it, unless the credentials cannot read that field at all.
        if (! $source->fieldSecurity && preg_match('/\b('.implode('|', self::UNSCOPED_SEARCH).')\s*\(/i', $bare, $match) === 1) {
            throw QueryRejectedException::because('the function ['.strtoupper($match[1]).'] searches every field, and this source hides some. Use MATCH with a field.');
        }

        preg_match_all('/`((?:[^`]|``)+)`|[A-Za-z_@][\w.@]*/', $bare, $matches, PREG_SET_ORDER);

        foreach ($matches as $token) {
            $field = isset($token[1]) ? str_replace('``', '`', $token[1]) : $token[0];

            if (self::hides($source, $field)) {
                throw QueryRejectedException::because("the field [{$field}] is hidden on this source.");
            }
        }
    }

    /**
     * Whether a field is one the source hides: a hidden name, a field under
     * it (`email.keyword` under `email`), or a match of a hidden pattern.
     */
    public static function hides(Source $source, string $field): bool
    {
        $field = strtolower($field);

        foreach ($source->hiddenColumns as $hidden) {
            if ($field === $hidden || str_starts_with($field, $hidden.'.') || (str_contains($hidden, '*') && Str::is($hidden, $field))) {
                return true;
            }
        }

        return false;
    }

    /**
     * The query without comments, and the same with every string emptied, so
     * that nothing inside a string is read as a command, an index or a field.
     *
     * @return array{string, string}
     */
    private function scan(string $query): array
    {
        $statement = '';
        $bare = '';
        $length = strlen($query);
        $i = 0;

        while ($i < $length) {
            $char = $query[$i];
            $next = $query[$i + 1] ?? '';

            if ($char === '/' && $next === '/') {
                $end = strpos($query, "\n", $i);
                $i = $end === false ? $length : $end;
                $statement .= ' ';
                $bare .= ' ';

                continue;
            }

            if ($char === '/' && $next === '*') {
                $end = strpos($query, '*/', $i + 2);

                if ($end === false) {
                    throw QueryRejectedException::because('a comment is not closed.');
                }

                $i = $end + 2;
                $statement .= ' ';
                $bare .= ' ';

                continue;
            }

            if ($char === '"') {
                $triple = substr($query, $i, 3) === '"""';
                $end = $triple ? strpos($query, '"""', $i + 3) : $this->stringEnd($query, $i + 1);

                if ($end === false) {
                    throw QueryRejectedException::because('a string is not closed.');
                }

                $end += $triple ? 3 : 1;
                $statement .= substr($query, $i, $end - $i);
                $bare .= '""';
                $i = $end;

                continue;
            }

            if ($char === '`') {
                $end = $i + 1;

                while (true) {
                    $end = strpos($query, '`', $end);

                    if ($end === false) {
                        throw QueryRejectedException::because('a quoted field name is not closed.');
                    }

                    if (($query[$end + 1] ?? '') !== '`') {
                        break;
                    }

                    $end += 2;
                }

                $quoted = substr($query, $i, $end + 1 - $i);

                if (str_contains($quoted, '|')) {
                    throw QueryRejectedException::because('a field name may not contain a pipe.');
                }

                $statement .= $quoted;
                $bare .= $quoted;
                $i = $end + 1;

                continue;
            }

            $statement .= $char;
            $bare .= $char;
            $i++;
        }

        return [$statement, $bare];
    }

    /**
     * Where the string that starts before `$from` ends, backslash escapes skipped.
     */
    private function stringEnd(string $query, int $from): int|false
    {
        for ($i = $from, $length = strlen($query); $i < $length; $i++) {
            if ($query[$i] === '\\') {
                $i++;

                continue;
            }

            if ($query[$i] === '"') {
                return $i;
            }
        }

        return false;
    }
}
