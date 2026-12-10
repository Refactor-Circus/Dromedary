<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Analysis\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Tools\Request;
use RefactorCircus\Dromedary\Domains\Analysis\Support\RunState;
use RefactorCircus\Dromedary\Domains\Analysis\Support\ToolOutcome;
use RefactorCircus\Dromedary\Domains\Source\Contracts\SchemaReader;
use RefactorCircus\Dromedary\Domains\Source\Support\TableSchema;

final class ListTablesTool extends AnalystTool
{
    public function __construct(private readonly SchemaReader $schema, ?RunState $run = null)
    {
        parent::__construct($run);
    }

    public function name(): string
    {
        return 'list-tables';
    }

    public function description(): string
    {
        return 'List the tables you may query, each with its column names. Call this first.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }

    protected function input(Request $request): ?string
    {
        return null;
    }

    protected function call(RunState $run, Request $request): ToolOutcome
    {
        $tables = array_values(array_map(
            fn (TableSchema $table): array => ['name' => $table->name, 'columns' => $table->columnNames()],
            $this->schema->tables($run->source),
        ));

        return new ToolOutcome($this->json(['tables' => $tables]), count($tables));
    }
}
