<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\CreateVerifiedQueryAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\CreateVerifiedQueryData;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\VerifiedQueryModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\VerifiedQueryResource;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Dromedary\Http\Requests\Request;

final class StoreVerifiedQueryRequest extends Request
{
    private ?Source $resolvedSource = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('create', VerifiedQueryModel::class) && $this->mayQuery($this->source());
    }

    public function rules(): array
    {
        return CreateVerifiedQueryData::rules();
    }

    public function persist(): JsonResponse
    {
        return (new VerifiedQueryResource(app(CreateVerifiedQueryAction::class)->execute($this->source(), CreateVerifiedQueryData::fromValidated($this->validated()))))->response()->setStatusCode(201);
    }

    private function source(): Source
    {
        return $this->resolvedSource ??= $this->sourceNamed($this->route('source'));
    }
}
