<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Actions;

use RefactorCircus\Dromedary\Domains\Source\Contracts\SchemaReader;
use RefactorCircus\Dromedary\Domains\Source\Events\SourceShowingActionEvent;
use RefactorCircus\Dromedary\Domains\Source\Events\SourceShowingFailedActionEvent;
use RefactorCircus\Dromedary\Domains\Source\Events\SourceShownActionEvent;
use RefactorCircus\Dromedary\Domains\Source\Services\Engines;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Dromedary\Domains\Source\Support\SourceSchema;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * A data source with the tables, columns and keys it offers.
 */
final class ShowSourceAction extends Action
{
    public function __construct(
        private readonly Engines $engines,
        private readonly SchemaReader $schema,
    ) {}

    protected function handle(Source $source): SourceSchema
    {
        SourceShowingActionEvent::dispatch($source);

        try {
            $shown = new SourceSchema(
                $source,
                $this->engines->for($source)->language($source),
                array_values($this->schema->tables($source)),
            );
        } catch (Throwable $exception) {
            SourceShowingFailedActionEvent::dispatch($exception, $source);

            throw $exception;
        }

        SourceShownActionEvent::dispatch($source);

        return $shown;
    }
}
