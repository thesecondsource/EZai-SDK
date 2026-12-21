<?php

namespace EzAi\Laravel\Http;

use EzAi\Laravel\Commerce\EzAiResult;
use EzAi\Laravel\EzAiManager;
use EzAi\Laravel\Tools\EzAiContext;
use EzAi\Laravel\Tools\EzAiToolException;
use EzAi\Laravel\Tools\ToolRegistry;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

/** Runs the tool an EZ AI request names (the signature was checked by VerifyEzAiSignature). */
class ToolController
{
    public function __invoke(Request $request, ToolRegistry $tools, EzAiManager $ezai): JsonResponse
    {
        $body = json_decode($request->getContent(), true);
        if (! is_array($body) || ! is_string($body['tool'] ?? null)) {
            return response()->json(['error' => 'Bad request.'], 400);
        }
        $tool = $tools->find($body['tool']);
        if (! $tool) {
            return response()->json(['error' => 'This lookup does not exist.'], 404);
        }
        $ctx = EzAiContext::fromRequest($body);
        if ($ctx->accountId === '' || $ctx->userId === '') {
            return response()->json(['error' => 'Bad request.'], 400);
        }
        if (! $tool->allows($ctx)) {
            return response()->json(['error' => 'This user is not allowed to see that.'], 403);
        }
        try {
            $ezai->enterAccount($ctx); // e.g. tenancy()->initialize($ctx->accountId), set with EzAi::resolveAccountUsing()
            $args = is_array($body['args'] ?? null) ? $body['args'] : [];
            $result = $tool->handle($args, $ctx);

            // A shop's tool (commerce) may also say what the chat shows: {"data": ..., "display": ...}.
            return response()->json($result instanceof EzAiResult ? $result->toArray() : ['data' => $result]);
        } catch (EzAiToolException $e) {
            return response()->json(['error' => $e->getMessage()], $e->status);
        } catch (ModelNotFoundException) {
            return response()->json(['error' => 'Nothing was found.'], 404);
        } catch (AuthorizationException) {
            return response()->json(['error' => 'This user is not allowed to see that.'], 403);
        } catch (ValidationException $e) {
            return response()->json(['error' => collect($e->errors())->flatten()->first() ?? 'Invalid details.'], 422);
        } catch (Throwable $e) {
            Log::error('EZ AI tool failed', ['tool' => $tool->name, 'account' => $ctx->accountId, 'request' => $ctx->requestId, 'error' => $e->getMessage()]);

            return response()->json(['message' => 'Internal error.'], 500);
        } finally {
            $ezai->leaveAccount($ctx);
        }
    }
}
