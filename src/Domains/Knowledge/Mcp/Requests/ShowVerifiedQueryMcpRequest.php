<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\ShowVerifiedQueryAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\VerifiedQueryModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\VerifiedQueryResource;
use RefactorCircus\Dromedary\Mcp\Requests\Request;

final class ShowVerifiedQueryMcpRequest extends Request
{
    private ?VerifiedQueryModel $resolvedVerifiedQuery = null;

    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('view', $this->verifiedQuery());
    }

    protected function rules(): array
    {
        return ['verified_query' => ['required', 'string']];
    }

    protected function handle(array $validated): ResponseFactory
    {
        return (new VerifiedQueryResource(app(ShowVerifiedQueryAction::class)->execute($this->verifiedQuery())))->toStructuredResponse();
    }

    private function verifiedQuery(): VerifiedQueryModel
    {
        return $this->resolvedVerifiedQuery ??= VerifiedQueryModel::query()->where('uuid', $this->get('verified_query'))->firstOrFail();
    }
}
