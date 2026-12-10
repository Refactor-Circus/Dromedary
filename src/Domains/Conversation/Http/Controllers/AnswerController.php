<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\ResourceResponse;
use RefactorCircus\Dromedary\Domains\Conversation\Http\Requests\CancelAnswerRequest;
use RefactorCircus\Dromedary\Domains\Conversation\Http\Requests\ShowAnswerRequest;
use RefactorCircus\Dromedary\Domains\Conversation\Http\Requests\VerifyAnswerRequest;
use RefactorCircus\Dromedary\Domains\Conversation\Resources\MessageResource;
use RefactorCircus\Dromedary\Domains\Knowledge\Resources\VerifiedQueryResource;

/**
 * The `@response` types name the payload each request's `persist()` builds,
 * for the OpenAPI document: the first docblock line is the operation's summary.
 */
final class AnswerController
{
    /**
     * Show an answer: its status, the written analysis, the steps taken and the charts rendered.
     *
     * @response MessageResource
     */
    public function show(ShowAnswerRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Cancel an answer that is pending or running.
     *
     * @response MessageResource
     */
    public function cancel(CancelAnswerRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Mark an answer correct: its question and query become a verified query.
     *
     * @response JsonResponse<ResourceResponse<VerifiedQueryResource>, 201>
     */
    public function verify(VerifyAnswerRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
