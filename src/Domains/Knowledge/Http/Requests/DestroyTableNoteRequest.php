<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Http\Requests;

use RefactorCircus\Dromedary\Domains\Knowledge\Actions\DeleteTableNoteAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\TableNoteModel;
use RefactorCircus\Dromedary\Http\Requests\Request;
use Symfony\Component\HttpFoundation\Response;

final class DestroyTableNoteRequest extends Request
{
    private ?TableNoteModel $resolvedTableNote = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('delete', $this->tableNote());
    }

    public function persist(): Response
    {
        app(DeleteTableNoteAction::class)->execute($this->tableNote());

        return new Response(status: 204);
    }

    private function tableNote(): TableNoteModel
    {
        return $this->resolvedTableNote ??= TableNoteModel::query()->where('uuid', $this->route('tableNote'))->firstOrFail();
    }
}
