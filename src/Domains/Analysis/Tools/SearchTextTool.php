<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Analysis\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Ai\Tools\Request;
use RefactorCircus\Dromedary\Domains\Analysis\Support\RunState;
use RefactorCircus\Dromedary\Domains\Analysis\Support\ToolOutcome;
use RefactorCircus\Dromedary\Domains\Source\Contracts\SchemaReader;
use RefactorCircus\Dromedary\Domains\Source\Services\QueryRunner;
use RefactorCircus\Dromedary\Domains\Source\Support\TableSchema;

/**
 * Ranked text search: the rows of one table that best match some words. Only
 * handed to the analyst on a source whose engine can rank. It builds a query
 * and sends it through the runner, like every other read.
 */
final class SearchTextTool extends AnalystTool
{
    /**
     * Text fields searched when the analyst names none.
     */
    private const int DEFAULT_FIELDS = 8;

    public function __construct(
        private readonly SchemaReader $schema,
        private readonly QueryRunner $runner,
        ?RunState $run = null,
    ) {
        parent::__construct($run);
    }

    public function name(): string
    {
        return 'search-text';
    }

    public function description(): string
    {
        return 'Find the rows of one table that best match some words, best first, each with its relevance score. Use it to look things up by name or description; use run-query to count, filter exactly or aggregate.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'table' => $schema->string()->description('The table name, as list-tables spells it.')->required(),
            'text' => $schema->string()->description('The words to look for.')->required(),
            'fields' => $schema->array()->items($schema->string())->description('The columns to match against. Leave out to search the table\'s text columns.'),
            'limit' => $schema->integer()->description('How many rows to return, 10 by default, 50 at most.'),
        ];
    }

    protected function input(Request $request): string
    {
        return $request->string('table')->toString().': '.$request->string('text')->toString();
    }

    protected function call(RunState $run, Request $request): ToolOutcome
    {
        $table = $this->schema->describe($run->source, $request->string('table')->toString());
        $text = trim($request->string('text')->toString());

        if ($text === '') {
            throw ValidationException::withMessages(['text' => 'Give the words to look for.']);
        }

        $limit = $request['limit'] ?? null;
        $limit = min(50, max(1, is_numeric($limit) ? (int) $limit : 10));

        $result = $this->runner->search($run->source, $table->name, $this->fields($table, $request['fields'] ?? null), $table->columnNames(), $text, $limit);

        if (! $run->source->shareRows) {
            return new ToolOutcome($this->json([
                'columns' => $result->columns,
                'row_count' => $result->rowCount,
                'rows' => 'Rows of this source are not shared. You can tell the person how many rows matched; they see the rows themselves.',
            ]), $result->rowCount);
        }

        return new ToolOutcome($this->json($this->forModel($result)), $result->rowCount);
    }

    /**
     * The columns to match against: the ones asked for, each of which the
     * table must offer, or the table's first text columns.
     *
     * @return list<string>
     */
    private function fields(TableSchema $table, mixed $asked): array
    {
        if (is_array($asked) && $asked !== []) {
            $fields = [];

            foreach ($asked as $field) {
                $field = is_scalar($field) ? (string) $field : '';

                if (! in_array($field, $table->columnNames(), true)) {
                    throw ValidationException::withMessages(['fields' => "The table [{$table->name}] has no column [{$field}]."]);
                }

                $fields[] = $field;
            }

            return array_values(array_unique($fields));
        }

        $text = [];

        foreach ($table->columns as $column) {
            if (preg_match('/\btext\b/', str_replace('_', ' ', $column['type'])) === 1) {
                $text[] = $column['name'];
            }
        }

        if ($text === []) {
            throw ValidationException::withMessages(['fields' => "The table [{$table->name}] has no text column. Name the columns to search in `fields`."]);
        }

        return array_slice($text, 0, self::DEFAULT_FIELDS);
    }
}
