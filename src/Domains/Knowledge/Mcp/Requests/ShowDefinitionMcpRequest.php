<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\ShowDefinitionAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\DefinitionModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\DefinitionResource;
use RefactorCircus\Dromedary\Mcp\Requests\Request;

final class ShowDefinitionMcpRequest extends Request
{
    private ?DefinitionModel $resolvedDefinition = null;

    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('view', $this->definition());
    }

    protected function rules(): array
    {
        return ['definition' => ['required', 'string']];
    }

    protected function handle(array $validated): ResponseFactory
    {
        return (new DefinitionResource(app(ShowDefinitionAction::class)->execute($this->definition())))->toStructuredResponse();
    }

    private function definition(): DefinitionModel
    {
        return $this->resolvedDefinition ??= DefinitionModel::query()->where('uuid', $this->get('definition'))->firstOrFail();
    }
}
