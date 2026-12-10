<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Analysis\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Tools\Request;
use RefactorCircus\Dromedary\Domains\Analysis\Support\RunState;
use RefactorCircus\Dromedary\Domains\Analysis\Support\ToolOutcome;
use RefactorCircus\Dromedary\Domains\Source\Services\QueryRunner;
use RefactorCircus\Dromedary\Domains\Source\Support\TimeRange;

final class RunQueryTool extends AnalystTool
{
    public function __construct(
        private readonly QueryRunner $runner,
        ?RunState $run = null,
    ) {
        parent::__construct($run);
    }

    public function name(): string
    {
        return 'run-query';
    }

    public function description(): string
    {
        return 'Run one read-only query and get its first rows back with the row count. An error comes back as text: read it, fix the query and try again.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('A single read-only query in the query language of this source.')->required(),
            'range' => $schema->string()->enum(TimeRange::PRESETS)->description('The period, for a query that uses the from and to parameters.'),
        ];
    }

    protected function input(Request $request): string
    {
        return $request->string('query')->toString();
    }

    protected function call(RunState $run, Request $request): ToolOutcome
    {
        $statement = $request->string('query')->toString();
        $result = $this->runner->run($run->source, $statement, range: $this->range($request));

        if (! $run->source->shareRows && ! $this->runner->aggregateOnly($run->source, $statement)) {
            return new ToolOutcome($this->json([
                'columns' => $result->columns,
                'row_count' => $result->rowCount,
                'more_rows_exist' => $result->truncated,
                'rows' => 'Rows of this source are not shared. Ask only for aggregates (COUNT, SUM, AVG, MIN, MAX) without grouping to see values.',
            ]), $result->rowCount);
        }

        return new ToolOutcome($this->json($this->forModel($result)), $result->rowCount);
    }
}
