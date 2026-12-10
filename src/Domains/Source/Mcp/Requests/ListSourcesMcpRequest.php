<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Dromedary\Domains\Source\Actions\ListSourcesAction;
use RefactorCircus\Dromedary\Domains\Source\Http\Resources\SourceResource;
use RefactorCircus\Dromedary\Mcp\Requests\Request;

final class ListSourcesMcpRequest extends Request
{
    protected function handle(array $validated): ResponseFactory
    {
        return SourceResource::collection(app(ListSourcesAction::class)->execute($this->user()))->toStructuredResponse();
    }
}
