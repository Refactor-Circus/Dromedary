<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\ResourceResponse;
use Illuminate\Pagination\CursorPaginator;
use RefactorCircus\Dromedary\Domains\Conversation\Http\Requests\DestroyConversationRequest;
use RefactorCircus\Dromedary\Domains\Conversation\Http\Requests\IndexConversationRequest;
use RefactorCircus\Dromedary\Domains\Conversation\Http\Requests\ShowConversationRequest;
use RefactorCircus\Dromedary\Domains\Conversation\Http\Requests\StoreConversationRequest;
use RefactorCircus\Dromedary\Domains\Conversation\Resources\ConversationResource;
use RefactorCircus\Dromedary\Domains\Conversation\Resources\MessageResource;
use Symfony\Component\HttpFoundation\Response;

/**
 * The `@response` types name the payload each request's `persist()` builds,
 * for the OpenAPI document: the first docblock line is the operation's summary.
 */
final class ConversationController
{
    /**
     * List conversations, most recently active first. People see their own unless they may see everyone's.
     *
     * @response AnonymousResourceCollection<CursorPaginator<ConversationResource>>
     */
    public function index(IndexConversationRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Ask a question about a source. Answers at once with the pending answer; poll it until it settles.
     *
     * @response JsonResponse<ResourceResponse<MessageResource>, 202>
     */
    public function store(StoreConversationRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Show a conversation with its questions and answers, each answer with its steps and charts.
     *
     * @response ConversationResource
     */
    public function show(ShowConversationRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Delete a conversation. Charts pinned to a dashboard are kept.
     *
     * @response 204
     */
    public function destroy(DestroyConversationRequest $request): Response
    {
        return $request->persist();
    }
}
