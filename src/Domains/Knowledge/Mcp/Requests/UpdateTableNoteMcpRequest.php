<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\UpdateTableNoteAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\UpdateTableNoteData;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\TableNoteModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\TableNoteResource;
use RefactorCircus\Dromedary\Mcp\Requests\Request;

final class UpdateTableNoteMcpRequest extends Request
{
    private ?TableNoteModel $resolvedTableNote = null;

    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('update', $this->tableNote());
    }

    protected function rules(): array
    {
        return ['table_note' => ['required', 'string']] + UpdateTableNoteData::rules();
    }

    protected function handle(array $validated): ResponseFactory
    {
        return (new TableNoteResource(app(UpdateTableNoteAction::class)->execute($this->tableNote(), UpdateTableNoteData::fromValidated($validated))))->toStructuredResponse();
    }

    private function tableNote(): TableNoteModel
    {
        return $this->resolvedTableNote ??= TableNoteModel::query()->where('uuid', $this->get('table_note'))->firstOrFail();
    }
}
