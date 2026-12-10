<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Http\Controllers;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Dromedary\Domains\Dashboard\Http\Requests\ShowChartRequest;
use RefactorCircus\Dromedary\Domains\Dashboard\Resources\ChartResource;

/**
 * The `@response` types name the payload each request's `persist()` builds,
 * for the OpenAPI document: the first docblock line is the operation's summary.
 */
final class ChartController
{
    /**
     * Show a chart with the rows its query returns now.
     *
     * @response ChartResource
     */
    public function show(ShowChartRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
