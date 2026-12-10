<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\CreateTableNoteAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\CreateTableNoteData;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\TableNoteModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\TableNoteResource;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Dromedary\Http\Requests\Request;

final class StoreTableNoteRequest extends Request
{
    private ?Source $resolvedSource = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('create', TableNoteModel::class) && $this->mayQuery($this->source());
    }

    public function rules(): array
    {
        return CreateTableNoteData::rules();
    }

    public function persist(): JsonResponse
    {
        return (new TableNoteResource(app(CreateTableNoteAction::class)->execute($this->source(), CreateTableNoteData::fromValidated($this->validated()))))->response()->setStatusCode(201);
    }

    private function source(): Source
    {
        return $this->resolvedSource ??= $this->sourceNamed($this->route('source'));
    }
}
