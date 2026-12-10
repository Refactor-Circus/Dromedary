<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\CreateDefinitionAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\CreateDefinitionData;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\DefinitionModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\DefinitionResource;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Dromedary\Http\Requests\Request;

final class StoreDefinitionRequest extends Request
{
    private ?Source $resolvedSource = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('create', DefinitionModel::class) && $this->mayQuery($this->source());
    }

    public function rules(): array
    {
        return CreateDefinitionData::rules();
    }

    public function persist(): JsonResponse
    {
        return (new DefinitionResource(app(CreateDefinitionAction::class)->execute($this->source(), CreateDefinitionData::fromValidated($this->validated()))))->response()->setStatusCode(201);
    }

    private function source(): Source
    {
        return $this->resolvedSource ??= $this->sourceNamed($this->route('source'));
    }
}
