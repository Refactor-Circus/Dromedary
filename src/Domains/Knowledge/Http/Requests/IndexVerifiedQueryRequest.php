<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\ListVerifiedQueriesAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\ListVerifiedQueriesData;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\VerifiedQueryModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\VerifiedQueryResource;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Dromedary\Http\Requests\Request;

final class IndexVerifiedQueryRequest extends Request
{
    private ?Source $resolvedSource = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('viewAny', VerifiedQueryModel::class) && $this->mayQuery($this->source());
    }

    public function rules(): array
    {
        return ListVerifiedQueriesData::rules();
    }

    public function persist(): JsonResponse
    {
        return VerifiedQueryResource::collection(app(ListVerifiedQueriesAction::class)->execute($this->source(), ListVerifiedQueriesData::fromValidated($this->validated())))->response();
    }

    private function source(): Source
    {
        return $this->resolvedSource ??= $this->sourceNamed($this->route('source'));
    }
}
