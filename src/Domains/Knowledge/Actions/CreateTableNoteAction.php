<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\CreateTableNoteData;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\TableNoteCreatedActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\TableNoteCreatingActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\TableNoteCreatingFailedActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\TableNoteModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Support\ChecksSource;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Create a table note: free text about one table.
 */
final class CreateTableNoteAction extends Action
{
    public function __construct(
        private readonly ChecksSource $checks,
    ) {}

    protected function handle(Source $source, CreateTableNoteData $data): TableNoteModel
    {
        TableNoteCreatingActionEvent::dispatch($source, $data);

        try {
            $result = DB::transaction(fn (): TableNoteModel => $this->perform($source, $data));
        } catch (Throwable $exception) {
            TableNoteCreatingFailedActionEvent::dispatch($exception, $source, $data);

            throw $exception;
        }

        TableNoteCreatedActionEvent::dispatch($result);

        return $result;
    }

    private function perform(Source $source, CreateTableNoteData $data): TableNoteModel
    {
        $table = $this->checks->table($source->key, $data->table);

        if (TableNoteModel::query()->where('source', $source->key)->where('table_name', $table)->exists()) {
            throw ValidationException::withMessages(['table' => "The table [{$table}] already has a note; update it instead."]);
        }

        return TableNoteModel::query()->create([
            'source' => $source->key,
            'table_name' => $table,
            'note' => $data->note,
        ]);
    }
}
