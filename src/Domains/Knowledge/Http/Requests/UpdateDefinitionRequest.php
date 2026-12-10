<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\UpdateDefinitionAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\UpdateDefinitionData;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\DefinitionModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\DefinitionResource;
use RefactorCircus\Dromedary\Http\Requests\Request;

final class UpdateDefinitionRequest extends Request
{
    private ?DefinitionModel $resolvedDefinition = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('update', $this->definition());
    }

    public function rules(): array
    {
        return UpdateDefinitionData::rules();
    }

    public function persist(): JsonResponse
    {
        return (new DefinitionResource(app(UpdateDefinitionAction::class)->execute($this->definition(), UpdateDefinitionData::fromValidated($this->validated()))))->response();
    }

    private function definition(): DefinitionModel
    {
        return $this->resolvedDefinition ??= DefinitionModel::query()->where('uuid', $this->route('definition'))->firstOrFail();
    }
}
