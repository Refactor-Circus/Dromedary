<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Dromedary\Domains\Source\Actions\ShowSourceAction;
use RefactorCircus\Dromedary\Domains\Source\Http\Resources\SourceResource;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Dromedary\Http\Requests\Request;

final class ShowSourceRequest extends Request
{
    private ?Source $resolvedSource = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->mayQuery($this->source());
    }

    public function persist(): JsonResponse
    {
        return (new SourceResource(app(ShowSourceAction::class)->execute($this->source())))->response();
    }

    private function source(): Source
    {
        return $this->resolvedSource ??= $this->sourceNamed($this->route('source'));
    }
}
