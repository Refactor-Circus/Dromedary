<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Analysis\Tools;

use Illuminate\Validation\ValidationException;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use RefactorCircus\Dromedary\Domains\Analysis\Support\RunState;
use RefactorCircus\Dromedary\Domains\Analysis\Support\ToolOutcome;
use RefactorCircus\Dromedary\Domains\Conversation\Actions\RecordStepAction;
use RefactorCircus\Dromedary\Domains\Conversation\Data\RecordStepData;
use RefactorCircus\Dromedary\Domains\Source\Support\QueryResult;
use RefactorCircus\Dromedary\Domains\Source\Support\TimeRange;
use RefactorCircus\Dromedary\Exceptions\DromedaryException;

/**
 * Base of the analyst's tools. Each is built for one run, so a call can only
 * reach that run's source. A call first asks the run whether it may go on,
 * then works, then is recorded as a step of the answer (its input, row
 * count, duration and error, never its rows) before the model sees the
 * result. A refused or failed call is returned to the model as text, so it
 * can correct itself.
 */
abstract class AnalystTool implements Tool
{
    public function __construct(protected readonly ?RunState $run = null) {}

    /**
     * The name the model calls the tool by.
     */
    abstract public function name(): string;

    /**
     * What is kept as the step's input: the query, the table, the chart title.
     */
    abstract protected function input(Request $request): ?string;

    abstract protected function call(RunState $run, Request $request): ToolOutcome;

    final public function handle(Request $request): string
    {
        $run = $this->run;

        if ($run === null) {
            return 'This tool only works inside an analysis.';
        }

        $stop = $run->begin();

        if ($stop !== null) {
            return $stop;
        }

        $started = hrtime(true);
        $error = null;
        $rows = null;

        try {
            $outcome = $this->call($run, $request);
            $output = $outcome->output;
            $rows = $outcome->rowCount;
        } catch (ValidationException $exception) {
            $error = implode(' ', array_merge(...array_values($exception->errors())));
            $output = $error;
        } catch (DromedaryException $exception) {
            $error = $exception->getMessage();
            $output = $error;
        }

        app(RecordStepAction::class)->execute($run->answer, new RecordStepData(
            tool: $this->name(),
            input: $this->input($request),
            rowCount: $rows,
            durationMs: (int) ((hrtime(true) - $started) / 1_000_000),
            error: $error,
        ));

        return $output;
    }

    /**
     * A result cut to what the model is given: `limits.model_rows` rows,
     * then fewer until it fits `limits.model_bytes`.
     *
     * @return array<string, mixed>
     */
    protected function forModel(QueryResult $result): array
    {
        $rows = array_slice($result->rows, 0, $this->limit('model_rows', 50));
        $bytes = $this->limit('model_bytes', 16384);

        while ($rows !== [] && strlen($this->json($rows)) > $bytes) {
            array_pop($rows);
        }

        $shown = [
            'columns' => $result->columns,
            'row_count' => $result->rowCount,
            'more_rows_exist' => $result->truncated,
            'rows_shown' => count($rows),
            'truncated' => count($rows) < $result->rowCount || $result->truncated,
            'rows' => $rows,
        ];

        if ($result->multiValued !== []) {
            $shown['multi_valued_columns'] = $result->multiValued;
            $shown['note'] = 'Cells of the multi-valued columns hold a JSON list. Use MV_EXPAND on the column for one row per value before grouping, counting or charting it.';
        }

        return $shown;
    }

    /**
     * The period a call names in `range`, or none; a validation error for a
     * name there is no range of.
     */
    protected function range(Request $request): ?TimeRange
    {
        $range = $request['range'] ?? null;

        return is_string($range) && $range !== '' ? TimeRange::preset($range) : null;
    }

    protected function limit(string $key, int $default): int
    {
        $value = config('dromedary.limits.'.$key);

        return is_numeric($value) && (int) $value > 0 ? (int) $value : $default;
    }

    /**
     * @param  array<array-key, mixed>  $value
     */
    protected function json(array $value): string
    {
        return (string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    }
}
