<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Http\Controllers;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\ResourceResponse;
use RefactorCircus\Dromedary\Domains\Chart\Http\Requests\IndexChartRequest;
use RefactorCircus\Dromedary\Domains\Chart\Http\Requests\SaveAnswerResultRequest;
use RefactorCircus\Dromedary\Domains\Chart\Http\Requests\SaveChartRequest;
use RefactorCircus\Dromedary\Domains\Chart\Http\Requests\ShowChartRequest;
use RefactorCircus\Dromedary\Domains\Chart\Http\Requests\UnsaveChartRequest;
use RefactorCircus\Dromedary\Domains\Chart\Http\Requests\UpdateChartRequest;
use RefactorCircus\Dromedary\Domains\Chart\Resources\ChartResource;

/**
 * The `@response` types name the payload each request's `persist()` builds,
 * for the OpenAPI document: the first docblock line is the operation's summary.
 */
final class ChartController
{
    /**
     * List the saved charts of the sources you may query, newest first.
     *
     * @response AnonymousResourceCollection<CursorPaginator<ChartResource>>
     */
    public function index(IndexChartRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Save what an answer found as a table, without a drawing.
     *
     * @response JsonResponse<ResourceResponse<ChartResource>, 201>
     */
    public function store(SaveAnswerResultRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Show a chart with the rows its query returns now, for a period.
     *
     * @response ResourceResponse<ChartResource>
     */
    public function show(ShowChartRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Rename a saved chart, or change the period it shows by default.
     *
     * @response ResourceResponse<ChartResource>
     */
    public function update(UpdateChartRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Save a chart, so it outlives its conversation and can be placed on a dashboard.
     *
     * @response ResourceResponse<ChartResource>
     */
    public function save(SaveChartRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Stop keeping a chart.
     *
     * @response ResourceResponse<ChartResource>
     */
    public function unsave(UnsaveChartRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
