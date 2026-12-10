<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Services;

use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Dromedary\Domains\Source\Contracts\SchemaReader;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Dromedary\Domains\Source\Support\TableSchema;

/**
 * Reads a source's schema through its engine, cached per source.
 */
final class CachedSchemaReader implements SchemaReader
{
    /**
     * Seconds a source's schema is kept before it is read again.
     */
    public const int TTL = 600;

    public function __construct(
        private readonly Engines $engines,
        private readonly Cache $cache,
    ) {}

    public function tables(Source $source): array
    {
        $tables = [];

        foreach ($this->read($source)['tables'] as $table) {
            $schema = TableSchema::fromArray($table);
            $tables[$schema->name] = $schema;
        }

        return $tables;
    }

    public function allTableNames(Source $source): array
    {
        return $this->read($source)['all'];
    }

    public function describe(Source $source, string $table): TableSchema
    {
        foreach ($this->tables($source) as $name => $schema) {
            if (strtolower($name) === strtolower($table)) {
                return $schema;
            }
        }

        throw ValidationException::withMessages(['table' => "The source [{$source->key}] has no table [{$table}]."]);
    }

    public function forget(Source $source): void
    {
        $this->cache->forget($this->key($source));
    }

    /**
     * @return array{all: list<string>, tables: list<array<string, mixed>>}
     */
    private function read(Source $source): array
    {
        /** @var array{all: list<string>, tables: list<array<string, mixed>>} $schema */
        $schema = $this->cache->remember($this->key($source), self::TTL, function () use ($source): array {
            $read = $this->engines->for($source)->introspect($source);

            return ['all' => $read['all'], 'tables' => array_map(fn (TableSchema $table): array => $table->toArray(), $read['tables'])];
        });

        return $schema;
    }

    private function key(Source $source): string
    {
        return 'dromedary:schema:'.$source->key;
    }
}
