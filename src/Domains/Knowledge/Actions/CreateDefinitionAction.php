<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Actions;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\CreateDefinitionData;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\DefinitionCreatedActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\DefinitionCreatingActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\DefinitionCreatingFailedActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\DefinitionModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Support\ChecksSource;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Create a definition: what the business means by a term.
 */
final class CreateDefinitionAction extends Action
{
    public function __construct(
        private readonly ChecksSource $checks,
    ) {}

    protected function handle(Source $source, CreateDefinitionData $data): DefinitionModel
    {
        DefinitionCreatingActionEvent::dispatch($source, $data);

        try {
            $result = DB::transaction(fn (): DefinitionModel => $this->perform($source, $data));
        } catch (Throwable $exception) {
            DefinitionCreatingFailedActionEvent::dispatch($exception, $source, $data);

            throw $exception;
        }

        DefinitionCreatedActionEvent::dispatch($result);

        return $result;
    }

    private function perform(Source $source, CreateDefinitionData $data): DefinitionModel
    {
        $this->checks->readable($source->key, $data->query);

        return DefinitionModel::query()->create([
            'source' => $source->key,
            'term' => $data->term,
            'slug' => $this->slug($source->key, $data->term, null),
            'meaning' => $data->meaning,
            'query' => $data->query,
        ]);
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
