<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Requests;

use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\DeleteTableNoteAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\TableNoteModel;
use RefactorCircus\Dromedary\Mcp\Requests\Request;

final class DeleteTableNoteMcpRequest extends Request
{
    private ?TableNoteModel $resolvedTableNote = null;

    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('delete', $this->tableNote());
    }

    protected function rules(): array
    {
        return ['table_note' => ['required', 'string']];
    }

    protected function handle(array $validated): ResponseFactory
    {
        app(DeleteTableNoteAction::class)->execute($this->tableNote());

        return Response::structured(['deleted' => true]);
    }

    private function tableNote(): TableNoteModel
    {
        return $this->resolvedTableNote ??= TableNoteModel::query()->where('uuid', $this->get('table_note'))->firstOrFail();
    }
}
