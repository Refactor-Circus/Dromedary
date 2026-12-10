<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\ResourceResponse;
use Illuminate\Pagination\CursorPaginator;
use RefactorCircus\Dromedary\Domains\Dashboard\Http\Requests\DestroyDashboardRequest;
use RefactorCircus\Dromedary\Domains\Dashboard\Http\Requests\IndexDashboardRequest;
use RefactorCircus\Dromedary\Domains\Dashboard\Http\Requests\PinChartRequest;
use RefactorCircus\Dromedary\Domains\Dashboard\Http\Requests\ShowDashboardRequest;
use RefactorCircus\Dromedary\Domains\Dashboard\Http\Requests\StoreDashboardRequest;
use RefactorCircus\Dromedary\Domains\Dashboard\Http\Requests\UnpinChartRequest;
use RefactorCircus\Dromedary\Domains\Dashboard\Http\Requests\UpdateDashboardRequest;
use RefactorCircus\Dromedary\Domains\Dashboard\Resources\DashboardResource;
use Symfony\Component\HttpFoundation\Response;

/**
 * The `@response` types name the payload each request's `persist()` builds,
 * for the OpenAPI document: the first docblock line is the operation's summary.
 */
final class DashboardController
{
    /**
     * List dashboards by name.
     *
     * @response AnonymousResourceCollection<CursorPaginator<DashboardResource>>
     */
    public function index(IndexDashboardRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Create a dashboard for one source.
     *
     * @response JsonResponse<ResourceResponse<DashboardResource>, 201>
     */
    public function store(StoreDashboardRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Show a dashboard with its pinned charts, in order.
     *
     * @response DashboardResource
     */
    public function show(ShowDashboardRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Rename a dashboard.
     *
     * @response DashboardResource
     */
    public function update(UpdateDashboardRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Delete a dashboard. Its charts stay with their answers.
     *
     * @response 204
     */
    public function destroy(DestroyDashboardRequest $request): Response
    {
        return $request->persist();
    }

    /**
     * Pin a chart to a dashboard of the same source.
     *
     * @response DashboardResource
     */
    public function pin(PinChartRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Take a chart off a dashboard.
     *
     * @response DashboardResource
     */
    public function unpin(UnpinChartRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
