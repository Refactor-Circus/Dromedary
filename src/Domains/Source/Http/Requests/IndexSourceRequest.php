<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Dromedary\Domains\Source\Actions\ListSourcesAction;
use RefactorCircus\Dromedary\Domains\Source\Http\Resources\SourceResource;
use RefactorCircus\Dromedary\Http\Requests\Request;

final class IndexSourceRequest extends Request
{
    public function persist(): JsonResponse
    {
        return SourceResource::collection(app(ListSourcesAction::class)->execute($this->user()))->response();
    }
}
