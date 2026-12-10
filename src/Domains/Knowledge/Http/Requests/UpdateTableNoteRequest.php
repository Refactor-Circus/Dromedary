<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\UpdateTableNoteAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\UpdateTableNoteData;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\TableNoteModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\TableNoteResource;
use RefactorCircus\Dromedary\Http\Requests\Request;

final class UpdateTableNoteRequest extends Request
{
    private ?TableNoteModel $resolvedTableNote = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('update', $this->tableNote());
    }

    public function rules(): array
    {
        return UpdateTableNoteData::rules();
    }

    public function persist(): JsonResponse
    {
        return (new TableNoteResource(app(UpdateTableNoteAction::class)->execute($this->tableNote(), UpdateTableNoteData::fromValidated($this->validated()))))->response();
    }

    private function tableNote(): TableNoteModel
    {
        return $this->resolvedTableNote ??= TableNoteModel::query()->where('uuid', $this->route('tableNote'))->firstOrFail();
    }
}
