<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\UpdateVerifiedQueryAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\UpdateVerifiedQueryData;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\VerifiedQueryModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\VerifiedQueryResource;
use RefactorCircus\Dromedary\Http\Requests\Request;

final class UpdateVerifiedQueryRequest extends Request
{
    private ?VerifiedQueryModel $resolvedVerifiedQuery = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('update', $this->verifiedQuery());
    }

    public function rules(): array
    {
        return UpdateVerifiedQueryData::rules();
    }

    public function persist(): JsonResponse
    {
        return (new VerifiedQueryResource(app(UpdateVerifiedQueryAction::class)->execute($this->verifiedQuery(), UpdateVerifiedQueryData::fromValidated($this->validated()))))->response();
    }

    private function verifiedQuery(): VerifiedQueryModel
    {
        return $this->resolvedVerifiedQuery ??= VerifiedQueryModel::query()->where('uuid', $this->route('verifiedQuery'))->firstOrFail();
    }
}
