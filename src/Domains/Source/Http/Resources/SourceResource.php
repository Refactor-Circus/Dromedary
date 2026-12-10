<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Http\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Dromedary\Domains\Source\Support\SourceSchema;
use RefactorCircus\Dromedary\Domains\Source\Support\TableSchema;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * A data source: its key, its label, and what of it is offered when its schema was read.
 *
 * @mixin SourceSchema
 */
final class SourceResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'key' => $schema->string()->description('The name the source is asked for by.')->required(),
            'label' => $schema->string()->required(),
            'share_rows' => $schema->boolean()->description('Whether rows of this source are sent to the model provider.')->required(),
            'driver' => $schema->string()->description('What kind of source it is: database or elasticsearch.')->required(),
            'language' => $schema->string()->description('The query language of the source: MySQL, MariaDB, PostgreSQL, SQLite or ES|QL. Only when one source is shown.'),
            'tables' => $schema->array()->items($schema->object([
                'name' => $schema->string()->required(),
                'columns' => $schema->array()->items($schema->object([
                    'name' => $schema->string()->required(),
                    'type' => $schema->string()->required(),
                    'nullable' => $schema->boolean()->required(),
                ]))->required(),
                'primary_key' => $schema->array()->items($schema->string())->required(),
                'foreign_keys' => $schema->array()->items($schema->object([
                    'columns' => $schema->array()->items($schema->string())->required(),
                    'references' => $schema->string()->required(),
                    'on' => $schema->array()->items($schema->string())->required(),
                ]))->required(),
                'unqueryable' => $schema->array()->items($schema->string())->description('Fields the table has that its query language cannot read, such as nested fields in Elasticsearch.')->required(),
            ]))->description('The tables the source offers. Only when one source is shown.'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $shown = $this->resource instanceof SourceSchema ? $this->resource : null;
        /** @var Source $source */
        $source = $shown === null ? $this->resource : $shown->source;

        return [
            'key' => $source->key,
            'label' => $source->label,
            'share_rows' => $source->shareRows,
            'driver' => $source->driver,
            'language' => $this->when($shown !== null, fn (): ?string => $shown?->language),
            'tables' => $this->when($shown !== null, fn (): array => array_map(fn (TableSchema $table): array => $table->toArray(), $shown->tables ?? [])),
        ];
    }
}
