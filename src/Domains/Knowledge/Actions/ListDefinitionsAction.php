<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Actions;

use Illuminate\Contracts\Pagination\CursorPaginator;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\ListDefinitionsData;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\DefinitionsListedActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\DefinitionsListingActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\DefinitionModel;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Keystone\Actions\Action;

/**
 * The definitions of a source, a cursor page at a time.
 */
final class ListDefinitionsAction extends Action
{
    /**
     * @return CursorPaginator<int, DefinitionModel>
     */
    protected function handle(Source $source, ListDefinitionsData $data = new ListDefinitionsData): CursorPaginator
    {
        DefinitionsListingActionEvent::dispatch($source);

        $result = $this->perform($source, $data);

        DefinitionsListedActionEvent::dispatch($source);

        return $result;
    }

    /**
     * @return CursorPaginator<int, DefinitionModel>
     */
    private function perform(Source $source, ListDefinitionsData $data = new ListDefinitionsData): CursorPaginator
    {
        return DefinitionModel::query()->where('source', $source->key)->orderBy('term')->cursorPaginate($data->perPage, ['*'], 'cursor', $data->cursor);
    }
}
