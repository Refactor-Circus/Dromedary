<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\UpdateDefinitionAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\UpdateDefinitionData;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\DefinitionModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\DefinitionResource;
use RefactorCircus\Dromedary\Mcp\Requests\Request;

final class UpdateDefinitionMcpRequest extends Request
{
    private ?DefinitionModel $resolvedDefinition = null;

    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('update', $this->definition());
    }

    protected function rules(): array
    {
        return ['definition' => ['required', 'string']] + UpdateDefinitionData::rules();
    }

    protected function handle(array $validated): ResponseFactory
    {
        return (new DefinitionResource(app(UpdateDefinitionAction::class)->execute($this->definition(), UpdateDefinitionData::fromValidated($validated))))->toStructuredResponse();
    }

    private function definition(): DefinitionModel
    {
        return $this->resolvedDefinition ??= DefinitionModel::query()->where('uuid', $this->get('definition'))->firstOrFail();
    }
}
