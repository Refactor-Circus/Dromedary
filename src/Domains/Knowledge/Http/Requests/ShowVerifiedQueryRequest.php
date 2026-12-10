<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\ShowVerifiedQueryAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\VerifiedQueryModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\VerifiedQueryResource;
use RefactorCircus\Dromedary\Http\Requests\Request;

final class ShowVerifiedQueryRequest extends Request
{
    private ?VerifiedQueryModel $resolvedVerifiedQuery = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('view', $this->verifiedQuery());
    }

    public function persist(): JsonResponse
    {
        return (new VerifiedQueryResource(app(ShowVerifiedQueryAction::class)->execute($this->verifiedQuery())))->response();
    }

    private function verifiedQuery(): VerifiedQueryModel
    {
        return $this->resolvedVerifiedQuery ??= VerifiedQueryModel::query()->where('uuid', $this->route('verifiedQuery'))->firstOrFail();
    }
}
