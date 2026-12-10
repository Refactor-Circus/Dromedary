<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\ResourceResponse;
use Illuminate\Pagination\CursorPaginator;
use RefactorCircus\Dromedary\Domains\Knowledge\Http\Requests\DestroyVerifiedQueryRequest;
use RefactorCircus\Dromedary\Domains\Knowledge\Http\Requests\IndexVerifiedQueryRequest;
use RefactorCircus\Dromedary\Domains\Knowledge\Http\Requests\ShowVerifiedQueryRequest;
use RefactorCircus\Dromedary\Domains\Knowledge\Http\Requests\StoreVerifiedQueryRequest;
use RefactorCircus\Dromedary\Domains\Knowledge\Http\Requests\UpdateVerifiedQueryRequest;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\VerifiedQueryResource;
use Symfony\Component\HttpFoundation\Response;

/**
 * The `@response` types name the payload each request's `persist()` builds,
 * for the OpenAPI document: the first docblock line is the operation's summary.
 */
final class VerifiedQueryController
{
    /**
     * List the verified queries of a source.
     *
     * @response AnonymousResourceCollection<CursorPaginator<VerifiedQueryResource>>
     */
    public function index(IndexVerifiedQueryRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Add a verified query to a source.
     *
     * @response JsonResponse<ResourceResponse<VerifiedQueryResource>, 201>
     */
    public function store(StoreVerifiedQueryRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Show a verified query.
     *
     * @response VerifiedQueryResource
     */
    public function show(ShowVerifiedQueryRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Change a verified query.
     *
     * @response VerifiedQueryResource
     */
    public function update(UpdateVerifiedQueryRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Delete a verified query.
     *
     * @response 204
     */
    public function destroy(DestroyVerifiedQueryRequest $request): Response
    {
        return $request->persist();
    }
}
