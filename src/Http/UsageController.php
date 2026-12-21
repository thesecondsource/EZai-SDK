<?php

namespace EzAi\Laravel\Http;

use EzAi\Laravel\EzAiManager;
use EzAi\Laravel\Tools\EzAiContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * EZ AI's usage check, sent before the AI answers each user message (the signature was checked by VerifyEzAiSignature): does this
 * account's plan on your platform still allow chats? Answers {"allowed": true, "remaining": n} or {"allowed": false, "remaining": n,
 * "message": "..."} from the callback set with EzAi::checkUsageUsing(). Any error status makes EZ AI show "Chat is unavailable right
 * now" instead of answering.
 */
class UsageController
{
    public function __invoke(Request $request, EzAiManager $ezai): JsonResponse
    {
        $body = json_decode($request->getContent(), true);
        if (! is_array($body)) {
            return response()->json(['error' => 'Bad request.'], 400);
        }
        $ctx = EzAiContext::fromRequest($body);
        $messageId = $ctx->messageId;
        if ($ctx->accountId === '' || $ctx->userId === '' || $messageId === '' || strlen($messageId) > 100) {
            return response()->json(['error' => 'Bad request.'], 400);
        }
        if (! $ezai->checksUsage()) {
            Log::error('EZ AI usage check received, but no checker is set: call EzAi::checkUsageUsing() in a service provider.');

            return response()->json(['error' => 'Usage check is not set up.'], 500);
        }
        try {
            $ezai->enterAccount($ctx);

            return response()->json($ezai->checkUsage($ctx, $messageId)->toArray());
        } catch (Throwable $e) {
            Log::error('EZ AI usage check failed', ['account' => $ctx->accountId, 'user' => $ctx->userId, 'message' => $messageId, 'error' => $e->getMessage()]);

            return response()->json(['error' => 'Internal error.'], 500);
        } finally {
            $ezai->leaveAccount($ctx);
        }
    }
}
