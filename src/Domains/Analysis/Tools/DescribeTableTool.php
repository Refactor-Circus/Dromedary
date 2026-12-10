<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Analysis\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Tools\Request;
use RefactorCircus\Dromedary\Domains\Analysis\Support\RunState;
use RefactorCircus\Dromedary\Domains\Analysis\Support\ToolOutcome;
use RefactorCircus\Dromedary\Domains\Source\Contracts\SchemaReader;
use RefactorCircus\Dromedary\Domains\Source\Services\QueryRunner;

final class DescribeTableTool extends AnalystTool
{
    public function __construct(
        private readonly SchemaReader $schema,
        private readonly QueryRunner $runner,
        ?RunState $run = null,
    ) {
        parent::__construct($run);
    }

    public function name(): string
    {
        return 'describe-table';
    }

    public function description(): string
    {
        return 'Describe one table: its columns with their types, its primary and foreign keys, any fields that cannot be queried, and a few sample rows when the source shares rows.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'table' => $schema->string()->description('The table name, as list-tables spells it.')->required(),
        ];
    }

    protected function input(Request $request): string
    {
        return $request->string('table')->toString();
    }

    protected function call(RunState $run, Request $request): ToolOutcome
    {
        $table = $this->schema->describe($run->source, $request->string('table')->toString());
        $described = $table->toArray();

        if (! $run->source->shareRows) {
            return new ToolOutcome($this->json($described + ['sample_rows' => 'Rows of this source are not shared; ask for aggregates.']));
        }

        $sample = $this->runner->sample($run->source, $table->name, $table->columnNames());

        return new ToolOutcome($this->json($described + ['sample_rows' => $sample->rows]), $sample->rowCount);
    }
}
