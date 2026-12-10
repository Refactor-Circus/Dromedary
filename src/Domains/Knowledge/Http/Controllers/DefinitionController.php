<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\ResourceResponse;
use Illuminate\Pagination\CursorPaginator;
use RefactorCircus\Dromedary\Domains\Knowledge\Http\Requests\DestroyDefinitionRequest;
use RefactorCircus\Dromedary\Domains\Knowledge\Http\Requests\IndexDefinitionRequest;
use RefactorCircus\Dromedary\Domains\Knowledge\Http\Requests\ShowDefinitionRequest;
use RefactorCircus\Dromedary\Domains\Knowledge\Http\Requests\StoreDefinitionRequest;
use RefactorCircus\Dromedary\Domains\Knowledge\Http\Requests\UpdateDefinitionRequest;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\DefinitionResource;
use Symfony\Component\HttpFoundation\Response;

/**
 * The `@response` types name the payload each request's `persist()` builds,
 * for the OpenAPI document: the first docblock line is the operation's summary.
 */
final class DefinitionController
{
    /**
     * List the definitions of a source.
     *
     * @response AnonymousResourceCollection<CursorPaginator<DefinitionResource>>
     */
    public function index(IndexDefinitionRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Add a definition to a source.
     *
     * @response JsonResponse<ResourceResponse<DefinitionResource>, 201>
     */
    public function store(StoreDefinitionRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Show a definition.
     *
     * @response DefinitionResource
     */
    public function show(ShowDefinitionRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Change a definition.
     *
     * @response DefinitionResource
     */
    public function update(UpdateDefinitionRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Delete a definition.
     *
     * @response 204
     */
    public function destroy(DestroyDefinitionRequest $request): Response
    {
        return $request->persist();
    }
}
