<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use RefactorCircus\Dromedary\Domains\Source\Http\Requests\IndexSourceRequest;
use RefactorCircus\Dromedary\Domains\Source\Http\Requests\ShowSourceRequest;
use RefactorCircus\Dromedary\Domains\Source\Http\Resources\SourceResource;

/**
 * The `@response` types name the payload each request's `persist()` builds,
 * for the OpenAPI document: the first docblock line is the operation's summary.
 */
final class SourceController
{
    /**
     * List the data sources the caller may query.
     *
     * @response AnonymousResourceCollection<SourceResource>
     */
    public function index(IndexSourceRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Show a data source with the tables, columns and keys it offers.
     *
     * @response SourceResource
     */
    public function show(ShowSourceRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
