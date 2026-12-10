<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\CreateTableNoteAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\CreateTableNoteData;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\TableNoteModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\TableNoteResource;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Dromedary\Mcp\Requests\Request;

final class CreateTableNoteMcpRequest extends Request
{
    private ?Source $resolvedSource = null;

    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('create', TableNoteModel::class) && $this->mayQuery($this->source());
    }

    protected function rules(): array
    {
        return ['source' => ['required', 'string']] + CreateTableNoteData::rules();
    }

    protected function handle(array $validated): ResponseFactory
    {
        return (new TableNoteResource(app(CreateTableNoteAction::class)->execute($this->source(), CreateTableNoteData::fromValidated($validated))))->toStructuredResponse();
    }

    private function source(): Source
    {
        return $this->resolvedSource ??= $this->sourceNamed($this->get('source'));
    }
}
