<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Requests;

use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\DeleteDefinitionAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\DefinitionModel;
use RefactorCircus\Dromedary\Mcp\Requests\Request;

final class DeleteDefinitionMcpRequest extends Request
{
    private ?DefinitionModel $resolvedDefinition = null;

    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('delete', $this->definition());
    }

    protected function rules(): array
    {
        return ['definition' => ['required', 'string']];
    }

    protected function handle(array $validated): ResponseFactory
    {
        app(DeleteDefinitionAction::class)->execute($this->definition());

        return Response::structured(['deleted' => true]);
    }

    private function definition(): DefinitionModel
    {
        return $this->resolvedDefinition ??= DefinitionModel::query()->where('uuid', $this->get('definition'))->firstOrFail();
    }
}
