<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\ListTableNotesAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\ListTableNotesData;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\TableNoteModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\TableNoteResource;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Dromedary\Http\Requests\Request;

final class IndexTableNoteRequest extends Request
{
    private ?Source $resolvedSource = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('viewAny', TableNoteModel::class) && $this->mayQuery($this->source());
    }

    public function rules(): array
    {
        return ListTableNotesData::rules();
    }

    public function persist(): JsonResponse
    {
        return TableNoteResource::collection(app(ListTableNotesAction::class)->execute($this->source(), ListTableNotesData::fromValidated($this->validated())))->response();
    }

    private function source(): Source
    {
        return $this->resolvedSource ??= $this->sourceNamed($this->route('source'));
    }
}
