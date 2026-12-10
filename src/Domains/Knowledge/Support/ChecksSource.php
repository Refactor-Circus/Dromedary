<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Support;

use Illuminate\Validation\ValidationException;
use RefactorCircus\Dromedary\Domains\Source\Contracts\SchemaReader;
use RefactorCircus\Dromedary\Domains\Source\Exceptions\QueryRejectedException;
use RefactorCircus\Dromedary\Domains\Source\Services\Engines;
use RefactorCircus\Dromedary\Domains\Source\Services\SourceRegistry;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;

/**
 * The rules knowledge follows against its source, as field-keyed validation
 * errors: the source exists, a saved query is a read the source allows, and a
 * noted table is one the source offers.
 */
final class ChecksSource
{
    public function __construct(
        private readonly SourceRegistry $sources,
        private readonly Engines $engines,
        private readonly SchemaReader $schema,
    ) {}

    public function source(string $key, string $field = 'source'): Source
    {
        if (! $this->sources->has($key)) {
            throw ValidationException::withMessages([$field => "No data source [{$key}] is configured."]);
        }

        return $this->sources->find($key);
    }

    public function readable(string $source, ?string $statement, string $field = 'query'): void
    {
        if ($statement === null || $statement === '') {
            return;
        }

        try {
            $resolved = $this->source($source);

            $this->engines->for($resolved)->check($resolved, $statement);
        } catch (QueryRejectedException $exception) {
            throw ValidationException::withMessages([$field => $exception->getMessage()]);
        }
    }

    /**
     * The table's name as the source spells it.
     */
    public function table(string $source, string $table, string $field = 'table'): string
    {
        try {
            return $this->schema->describe($this->source($source), $table)->name;
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages([$field => $exception->errors()['table'] ?? $exception->getMessage()]);
        }
    }
}
