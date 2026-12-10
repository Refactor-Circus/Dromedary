<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Http\Requests;

use RefactorCircus\Dromedary\Domains\Knowledge\Actions\DeleteDefinitionAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\DefinitionModel;
use RefactorCircus\Dromedary\Http\Requests\Request;
use Symfony\Component\HttpFoundation\Response;

final class DestroyDefinitionRequest extends Request
{
    private ?DefinitionModel $resolvedDefinition = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('delete', $this->definition());
    }

    public function persist(): Response
    {
        app(DeleteDefinitionAction::class)->execute($this->definition());

        return new Response(status: 204);
    }

    private function definition(): DefinitionModel
    {
        return $this->resolvedDefinition ??= DefinitionModel::query()->where('uuid', $this->route('definition'))->firstOrFail();
    }
}
