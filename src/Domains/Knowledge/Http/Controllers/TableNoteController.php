<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\ResourceResponse;
use Illuminate\Pagination\CursorPaginator;
use RefactorCircus\Dromedary\Domains\Knowledge\Http\Requests\DestroyTableNoteRequest;
use RefactorCircus\Dromedary\Domains\Knowledge\Http\Requests\IndexTableNoteRequest;
use RefactorCircus\Dromedary\Domains\Knowledge\Http\Requests\StoreTableNoteRequest;
use RefactorCircus\Dromedary\Domains\Knowledge\Http\Requests\UpdateTableNoteRequest;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\TableNoteResource;
use Symfony\Component\HttpFoundation\Response;

/**
 * The `@response` types name the payload each request's `persist()` builds,
 * for the OpenAPI document: the first docblock line is the operation's summary.
 */
final class TableNoteController
{
    /**
     * List the table notes of a source.
     *
     * @response AnonymousResourceCollection<CursorPaginator<TableNoteResource>>
     */
    public function index(IndexTableNoteRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Add a table note to a source.
     *
     * @response JsonResponse<ResourceResponse<TableNoteResource>, 201>
     */
    public function store(StoreTableNoteRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Change a table note.
     *
     * @response TableNoteResource
     */
    public function update(UpdateTableNoteRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Delete a table note.
     *
     * @response 204
     */
    public function destroy(DestroyTableNoteRequest $request): Response
    {
        return $request->persist();
    }
}
