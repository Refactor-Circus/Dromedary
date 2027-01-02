<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use RefactorCircus\Dromedary\Domains\Source\Events\SourcesListedActionEvent;
use RefactorCircus\Dromedary\Domains\Source\Events\SourcesListingActionEvent;
use RefactorCircus\Dromedary\Domains\Source\Events\SourcesListingFailedActionEvent;
use RefactorCircus\Dromedary\Domains\Source\Services\SourceAccess;
use RefactorCircus\Dromedary\Domains\Source\Services\SourceRegistry;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * The data sources the viewer may query, by label.
 */
final class ListSourcesAction extends Action
{
    public function __construct(
        private readonly SourceRegistry $sources,
        private readonly SourceAccess $access,
    ) {}

    /**
     * @return list<Source>
     */
    protected function handle(?Authenticatable $viewer = null): array
    {
        SourcesListingActionEvent::dispatch();

        try {
            $sources = array_values(array_filter(
                $this->sources->all(),
                fn (Source $source): bool => $this->access->allows($viewer, $source),
            ));

            usort($sources, fn (Source $a, Source $b): int => [$a->label, $a->key] <=> [$b->label, $b->key]);
        } catch (Throwable $exception) {
            SourcesListingFailedActionEvent::dispatch($exception);

            throw $exception;
        }

        SourcesListedActionEvent::dispatch();

        return $sources;
    }
}
