<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Console\Commands;

use Illuminate\Console\Command;
use RefactorCircus\Dromedary\Domains\Source\Contracts\SchemaReader;
use RefactorCircus\Dromedary\Domains\Source\Services\SourceRegistry;
use RefactorCircus\Dromedary\Exceptions\DromedaryException;

final class SchemaCommand extends Command
{
    protected $signature = 'dromedary:schema {source : The key of the source in dromedary.sources} {--refresh : Read the schema again instead of using the cached one}';

    protected $description = 'Show the tables and columns a data source offers the analyst';

    public function handle(SourceRegistry $sources, SchemaReader $schema): int
    {
        try {
            $source = $sources->find((string) $this->argument('source'));

            if ($this->option('refresh') === true) {
                $schema->forget($source);
            }

            $tables = $schema->tables($source);
        } catch (DromedaryException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        foreach ($tables as $table) {
            $this->components->twoColumnDetail($table->name, implode(', ', $table->columnNames()));
        }

        $this->components->info(count($tables).' table(s) offered by ['.$source->key.'].');

        return self::SUCCESS;
    }
}
