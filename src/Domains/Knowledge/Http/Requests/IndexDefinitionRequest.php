<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\ListDefinitionsAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\ListDefinitionsData;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\DefinitionModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\DefinitionResource;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Dromedary\Http\Requests\Request;

final class IndexDefinitionRequest extends Request
{
    private ?Source $resolvedSource = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('viewAny', DefinitionModel::class) && $this->mayQuery($this->source());
    }

    public function rules(): array
    {
        return ListDefinitionsData::rules();
    }

    public function persist(): JsonResponse
    {
        return DefinitionResource::collection(app(ListDefinitionsAction::class)->execute($this->source(), ListDefinitionsData::fromValidated($this->validated())))->response();
    }

    private function source(): Source
    {
        return $this->resolvedSource ??= $this->sourceNamed($this->route('source'));
    }
}
