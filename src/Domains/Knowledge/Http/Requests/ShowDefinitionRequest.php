<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\ShowDefinitionAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\DefinitionModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\DefinitionResource;
use RefactorCircus\Dromedary\Http\Requests\Request;

final class ShowDefinitionRequest extends Request
{
    private ?DefinitionModel $resolvedDefinition = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('view', $this->definition());
    }

    public function persist(): JsonResponse
    {
        return (new DefinitionResource(app(ShowDefinitionAction::class)->execute($this->definition())))->response();
    }

    private function definition(): DefinitionModel
    {
        return $this->resolvedDefinition ??= DefinitionModel::query()->where('uuid', $this->route('definition'))->firstOrFail();
    }
}
