<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Services;

use RefactorCircus\Dromedary\Domains\Source\Contracts\SchemaReader;
use RefactorCircus\Dromedary\Domains\Source\Contracts\StatementGuard;
use RefactorCircus\Dromedary\Domains\Source\Exceptions\QueryRejectedException;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;

/**
 * Accepts a statement only when it is a single SELECT (or WITH ... SELECT)
 * that names nothing the source hides.
 *
 * It is a tokenizer, not a parser, and errs towards refusing. It is the
 * second lock: every statement it accepts still runs in a read-only
 * transaction, and the source's database user should only be able to SELECT.
 * What it executes is what it analysed: comments are removed from the
 * statement it returns, and anything whose meaning differs between databases
 * (backslashes in strings, dollar quoting) is refused outright.
 */
final class QueryGuard implements StatementGuard
{
    /**
     * Words a read never needs outside a string or a quoted identifier.
     *
     * @var list<string>
     */
    private const array WORDS = [
        'insert', 'update', 'delete', 'merge', 'into', 'truncate', 'drop', 'alter', 'create',
        'grant', 'revoke', 'pragma', 'attach', 'detach', 'outfile', 'dumpfile', 'returning',
    ];

    /**
     * Functions that read files, wait, lock, change settings or reach other
     * servers.
     *
     * @var list<string>
     */
    private const array FUNCTIONS = [
        'load_file', 'sleep', 'benchmark', 'get_lock', 'release_lock', 'dblink\w*', 'lo_import', 'lo_export',
        'set_config', 'current_setting', 'query_to_xml\w*', 'database_to_xml\w*', 'nextval', 'setval',
        'load_extension', 'readfile', 'writefile', 'sys_exec', 'sys_eval',
    ];

    /**
     * Functions that return whole rows, which would carry a hidden column out.
     *
     * @var list<string>
     */
    private const array ROW_FUNCTIONS = ['row_to_json', 'to_json', 'to_jsonb', 'json_agg', 'jsonb_agg', 'hstore'];

    /**
     * @var list<string>
     */
    private const array SYSTEM = [
        'information_schema', 'pg_catalog', 'performance_schema', 'mysql', 'sys',
        'sqlite_master', 'sqlite_schema', 'sqlite_temp_master', 'sqlite_temp_schema',
    ];

    public function __construct(private readonly SchemaReader $schema) {}

    public function check(Source $source, string $sql): string
    {
        [$statement, $bare, $quoted] = $this->scan($sql);

        $statement = rtrim($statement, "; \t\n\r");
        $bare = strtolower(rtrim($bare, "; \t\n\r"));

        // The time-range parameters are values the runner binds; to the
        // checks below they are a literal, not the words FROM and TO.
        $bare = (string) preg_replace('/(?<![:\w]):(from|to)\b/', '0', $bare);

        if (trim($bare) === '') {
            throw QueryRejectedException::because('the statement is empty.');
        }

        if (str_contains($bare, ';')) {
            throw QueryRejectedException::because('only one statement may be run at a time.');
        }

        if (preg_match('/^[\s(]*(select|with)\b/', $bare) !== 1) {
            throw QueryRejectedException::because('only SELECT statements (or WITH ... SELECT) are allowed.');
        }

        foreach (self::WORDS as $word) {
            if (preg_match('/\b'.$word.'\b/', $bare) === 1) {
                throw QueryRejectedException::because('['.strtoupper($word).'] is not allowed; this connection is read-only. Quote it if it is a column name.');
            }
        }

        if (preg_match('/\bfor\s+(update|share|no\s+key\s+update|key\s+share)\b|\block\s+in\s+share\s+mode\b/', $bare) === 1) {
            throw QueryRejectedException::because('locking clauses are not allowed.');
        }

        if (preg_match('/\b('.implode('|', self::FUNCTIONS).')\s*\(/', $bare, $match) === 1) {
            throw QueryRejectedException::because("the function [{$match[1]}] is not allowed.");
        }

        if (str_contains($bare, '@@') || preg_match('/@\w+\s*:=/', $bare) === 1) {
            throw QueryRejectedException::because('server and user variables are not allowed.');
        }

        preg_match_all('/[a-z_][a-z0-9_]*/', $bare, $matches);
        $words = array_values(array_unique([...$matches[0], ...$quoted]));

        $this->refuseSystemObjects($bare, $words, $quoted);
        $this->refuseHidden($source, $bare, $words);

        return trim($statement);
    }

    /**
     * @param  list<string>  $words
     * @param  list<string>  $quoted
     */
    private function refuseSystemObjects(string $bare, array $words, array $quoted): void
    {
        foreach ($words as $word) {
            if (str_starts_with($word, 'pg_') || str_starts_with($word, 'sqlite_') || in_array($word, ['information_schema', 'performance_schema'], true)) {
                throw QueryRejectedException::because("system object [{$word}] is not available.");
            }
        }

        foreach (self::SYSTEM as $name) {
            if (in_array($name, $quoted, true) || preg_match('/\b'.$name.'\s*\./', $bare) === 1) {
                throw QueryRejectedException::because("system object [{$name}] is not available.");
            }
        }
    }

    /**
     * @param  list<string>  $words
     */
    private function refuseHidden(Source $source, string $bare, array $words): void
    {
        $offered = array_map(strtolower(...), array_keys($this->schema->tables($source)));

        foreach ($this->schema->allTableNames($source) as $table) {
            if (! in_array($table, $offered, true) && in_array($table, $words, true)) {
                throw QueryRejectedException::because("table [{$table}] is not available in this source.");
            }
        }

        foreach ($source->tablesWithHiddenColumns() as $table) {
            if (! in_array($table, $words, true)) {
                continue;
            }

            foreach ($source->hiddenIn($table) as $column) {
                if (in_array($column, $words, true)) {
                    throw QueryRejectedException::because("column [{$table}.{$column}] is not available in this source.");
                }
            }

            $starless = (string) preg_replace('/\bcount\s*\(\s*\*\s*\)/', 'count()', $bare);

            if (preg_match('/(?:\bselect\b(?:\s+(?:distinct|all)\b)?|,)\s*\*|\.\s*\*/', $starless) === 1) {
                throw QueryRejectedException::because("name the columns you need: [{$table}] has columns that are not available, so * cannot be used with it.");
            }

            if (preg_match('/\b('.implode('|', self::ROW_FUNCTIONS).')\s*\(/', $bare, $match) === 1) {
                throw QueryRejectedException::because("the function [{$match[1]}] cannot be used with [{$table}], which has columns that are not available.");
            }
        }
    }

    /**
     * Walk the statement once and return it three ways: as it will be
     * executed (comments removed), bare (comments removed, string literals
     * emptied, quoted identifiers blanked), and the quoted identifiers it
     * named, lower-case.
     *
     * @return array{0: string, 1: string, 2: list<string>}
     */
    private function scan(string $sql): array
    {
        if (preg_match('/\$[A-Za-z_0-9]*\$/', $sql) === 1) {
            throw QueryRejectedException::because('dollar-quoted strings are not allowed.');
        }

        $statement = '';
        $bare = '';
        $quoted = [];
        $length = strlen($sql);
        $i = 0;

        while ($i < $length) {
            $char = $sql[$i];
            $next = $sql[$i + 1] ?? '';

            if (($char === '-' && $next === '-') || $char === '#') {
                $end = strpos($sql, "\n", $i);
                $i = $end === false ? $length : $end;

                continue;
            }

            if ($char === '/' && $next === '*') {
                $i = $this->skipBlockComment($sql, $i);
                $statement .= ' ';
                $bare .= ' ';

                continue;
            }

            if ($char === "'" || $char === '"' || $char === '`') {
                [$content, $end] = $this->quoted($sql, $i, $char);

                $statement .= substr($sql, $i, $end - $i);

                if ($char === "'") {
                    $bare .= "''";
                } else {
                    $bare .= ' ';
                    $quoted[] = strtolower($content);
                }

                $i = $end;

                continue;
            }

            $statement .= $char;
            $bare .= $char;
            $i++;
        }

        return [$statement, $bare, $quoted];
    }

    /**
     * The index after a block comment starting at $start; comments may nest.
     */
    private function skipBlockComment(string $sql, int $start): int
    {
        $depth = 0;
        $length = strlen($sql);
        $i = $start;

        while ($i < $length) {
            $pair = substr($sql, $i, 2);

            if ($pair === '/*') {
                $depth++;
                $i += 2;
            } elseif ($pair === '*/') {
                $depth--;
                $i += 2;

                if ($depth === 0) {
                    return $i;
                }
            } else {
                $i++;
            }
        }

        throw QueryRejectedException::because('a comment is not closed.');
    }

    /**
     * The content of a quoted string or identifier starting at $start, and
     * the index after its closing quote. A doubled quote is the quote itself.
     * Backslashes are refused: databases disagree on whether one escapes the
     * quote that follows, so a string holding one could end in different
     * places for the guard and for the database.
     *
     * @return array{0: string, 1: int}
     */
    private function quoted(string $sql, int $start, string $quote): array
    {
        $length = strlen($sql);
        $content = '';
        $i = $start + 1;

        while ($i < $length) {
            $char = $sql[$i];

            if ($char === '\\') {
                throw QueryRejectedException::because('backslashes are not allowed inside quotes; double the quote to escape it.');
            }

            if ($char === $quote) {
                if (($sql[$i + 1] ?? '') === $quote) {
                    $content .= $quote;
                    $i += 2;

                    continue;
                }

                return [$content, $i + 1];
            }

            $content .= $char;
            $i++;
        }

        throw QueryRejectedException::because('a quote is not closed.');
    }
}
