<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Support;

use Illuminate\Validation\ValidationException;

/**
 * Checks a Vega-Lite spec the analyst wrote before it is stored and later
 * rendered in a browser. The data always comes from the chart's query, so a
 * spec may carry none of its own, load nothing, link nowhere and compute
 * nothing: do the arithmetic in the query.
 */
final class ChartSpec
{
    /**
     * @var list<string>
     */
    public const array MARKS = ['bar', 'line', 'area', 'point', 'arc', 'rect', 'text'];

    /**
     * Keys a spec may have at its top level.
     *
     * @var list<string>
     */
    /**
     * The spec of a saved result that has no drawing: its rows are shown as
     * a table, and a single cell as one figure.
     *
     * @var array{display: string}
     */
    public const array TABLE = ['display' => 'table'];

    private const array TOP = ['$schema', 'title', 'description', 'mark', 'encoding', 'layer', 'width', 'height'];

    /**
     * Keys refused wherever they appear.
     *
     * @var list<string>
     */
    private const array FORBIDDEN = ['data', 'datasets', 'params', 'transform', 'href', 'url', 'signals', 'usermeta', 'expr', 'datum'];

    private const int MAX_BYTES = 16384;

    /**
     * The spec, checked.
     *
     * @param  array<array-key, mixed>  $spec
     * @return array<string, mixed>
     *
     * @throws ValidationException keyed `spec`.
     */
    public static function validate(array $spec): array
    {
        if ($spec === [] || array_is_list($spec)) {
            self::fail('The chart spec must be a Vega-Lite object with a mark and an encoding.');
        }

        if (strlen((string) json_encode($spec)) > self::MAX_BYTES) {
            self::fail('The chart spec is too large; keep it under 16 KB and leave the data to the query.');
        }

        foreach (array_keys($spec) as $key) {
            if (! in_array($key, self::TOP, true)) {
                self::fail("The chart spec may not have [{$key}]. Allowed: ".implode(', ', self::TOP).'.');
            }
        }

        self::refuseForbidden($spec);

        $layers = $spec['layer'] ?? null;

        if (is_array($layers)) {
            if ($layers === [] || ! array_is_list($layers)) {
                self::fail('A layered chart needs a list of layers.');
            }

            foreach ($layers as $layer) {
                if (! is_array($layer)) {
                    self::fail('Each layer must be an object with a mark and an encoding.');
                }

                self::mark($layer['mark'] ?? null);
            }
        } else {
            self::mark($spec['mark'] ?? null);

            if (! is_array($spec['encoding'] ?? null)) {
                self::fail('The chart spec needs an encoding.');
            }
        }

        /** @var array<string, mixed> $spec */
        return $spec;
    }

    private static function mark(mixed $mark): void
    {
        $type = is_array($mark) ? ($mark['type'] ?? null) : $mark;

        if (! is_string($type) || ! in_array($type, self::MARKS, true)) {
            self::fail('The chart mark must be one of: '.implode(', ', self::MARKS).'.');
        }
    }

    /**
     * @param  array<array-key, mixed>  $node
     */
    private static function refuseForbidden(array $node): void
    {
        foreach ($node as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::FORBIDDEN, true)) {
                self::fail("The chart spec may not have [{$key}]: the data comes from the chart's query, and a spec may not load, link or compute anything.");
            }

            if (is_array($value)) {
                self::refuseForbidden($value);
            }
        }
    }

    private static function fail(string $message): never
    {
        throw ValidationException::withMessages(['spec' => $message]);
    }
}
