<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\CreateDefinitionAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\CreateDefinitionData;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\DefinitionModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\DefinitionResource;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Dromedary\Mcp\Requests\Request;

final class CreateDefinitionMcpRequest extends Request
{
    private ?Source $resolvedSource = null;

    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('create', DefinitionModel::class) && $this->mayQuery($this->source());
    }

    protected function rules(): array
    {
        return ['source' => ['required', 'string']] + CreateDefinitionData::rules();
    }

    protected function handle(array $validated): ResponseFactory
    {
        return (new DefinitionResource(app(CreateDefinitionAction::class)->execute($this->source(), CreateDefinitionData::fromValidated($validated))))->toStructuredResponse();
    }

    private function source(): Source
    {
        return $this->resolvedSource ??= $this->sourceNamed($this->get('source'));
    }
}
