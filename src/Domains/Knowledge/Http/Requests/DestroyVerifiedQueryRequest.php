<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Http\Requests;

use RefactorCircus\Dromedary\Domains\Knowledge\Actions\DeleteVerifiedQueryAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\VerifiedQueryModel;
use RefactorCircus\Dromedary\Http\Requests\Request;
use Symfony\Component\HttpFoundation\Response;

final class DestroyVerifiedQueryRequest extends Request
{
    private ?VerifiedQueryModel $resolvedVerifiedQuery = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('delete', $this->verifiedQuery());
    }

    public function persist(): Response
    {
        app(DeleteVerifiedQueryAction::class)->execute($this->verifiedQuery());

        return new Response(status: 204);
    }

    private function verifiedQuery(): VerifiedQueryModel
    {
        return $this->resolvedVerifiedQuery ??= VerifiedQueryModel::query()->where('uuid', $this->route('verifiedQuery'))->firstOrFail();
    }
}
