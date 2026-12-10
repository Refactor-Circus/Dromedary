<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\CreateVerifiedQueryAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\CreateVerifiedQueryData;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\VerifiedQueryModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\VerifiedQueryResource;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Dromedary\Mcp\Requests\Request;

final class CreateVerifiedQueryMcpRequest extends Request
{
    private ?Source $resolvedSource = null;

    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('create', VerifiedQueryModel::class) && $this->mayQuery($this->source());
    }

    protected function rules(): array
    {
        return ['source' => ['required', 'string']] + CreateVerifiedQueryData::rules();
    }

    protected function handle(array $validated): ResponseFactory
    {
        return (new VerifiedQueryResource(app(CreateVerifiedQueryAction::class)->execute($this->source(), CreateVerifiedQueryData::fromValidated($validated))))->toStructuredResponse();
    }

    private function source(): Source
    {
        return $this->resolvedSource ??= $this->sourceNamed($this->get('source'));
    }
}
