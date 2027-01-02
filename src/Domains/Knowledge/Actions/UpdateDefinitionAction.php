<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Actions;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\UpdateDefinitionData;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\DefinitionUpdatedActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\DefinitionUpdatingActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\DefinitionUpdatingFailedActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\DefinitionModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Support\ChecksSource;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Change a definition.
 */
final class UpdateDefinitionAction extends Action
{
    public function __construct(
        private readonly ChecksSource $checks,
    ) {}

    protected function handle(DefinitionModel $definition, UpdateDefinitionData $data): DefinitionModel
    {
        DefinitionUpdatingActionEvent::dispatch($definition, $data);

        try {
            $result = DB::transaction(fn (): DefinitionModel => $this->perform($definition, $data));
        } catch (Throwable $exception) {
            DefinitionUpdatingFailedActionEvent::dispatch($exception, $definition, $data);

            throw $exception;
        }

        DefinitionUpdatedActionEvent::dispatch($result);

        return $result;
    }

    private function perform(DefinitionModel $definition, UpdateDefinitionData $data): DefinitionModel
    {
        if ($data->has('query') && is_string($data->query)) {
            $this->checks->readable($definition->source, $data->query);
        }

        if (is_string($data->term)) {
            $definition->term = $data->term;
            $definition->slug = $this->slug($definition->source, $data->term, $definition);
        }

        if (is_string($data->meaning)) {
            $definition->meaning = $data->meaning;
        }

        if ($data->has('query')) {
            $definition->query = is_string($data->query) && $data->query !== '' ? $data->query : null;
        }

        $definition->save();

        return $definition;
    }

    /**
     * A slug for the term that no other definition of the source holds.
     */
    private function slug(string $source, string $term, ?DefinitionModel $except): string
    {
        $slug = Str::slug($term);
        $slug = $slug === '' ? 'definition' : $slug;

        $taken = DefinitionModel::query()
            ->where('source', $source)
            ->where('slug', $slug)
            ->when($except !== null, fn (Builder $query): Builder => $query->whereKeyNot($except?->getKey()))
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages(['term' => "The source already defines [{$term}]."]);
        }

        return $slug;
    }
}
