<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Dromedary\Domains\Source\Actions\ShowSourceAction;
use RefactorCircus\Dromedary\Domains\Source\Http\Resources\SourceResource;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Dromedary\Mcp\Requests\Request;

final class ShowSourceMcpRequest extends Request
{
    private ?Source $resolvedSource = null;

    protected function authorize(): bool
    {
        return parent::authorize() && $this->mayQuery($this->source());
    }

    protected function rules(): array
    {
        return ['source' => ['required', 'string']];
    }

    protected function handle(array $validated): ResponseFactory
    {
        return (new SourceResource(app(ShowSourceAction::class)->execute($this->source())))->toStructuredResponse();
    }

    private function source(): Source
    {
        return $this->resolvedSource ??= $this->sourceNamed($this->get('source'));
    }
}
