<?php

namespace EzAi\Laravel\Http;

use EzAi\Laravel\Commerce\EzAiEvent;
use EzAi\Laravel\Commerce\EzAiEventResult;
use EzAi\Laravel\EzAiManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * A shop event from the chat (commerce; the signature was checked by VerifyEzAiSignature): a card's Add to cart, a product opened, a
 * page view from widget.js. Answers with the handler set by EzAi::handleEventsUsing(): {"cart": ..., "note": ...}, or a 422
 * {"error": "..."} the shopper sees. Any other failure shows "The shop cannot be reached right now" in the chat.
 */
class EventController
{
    public function __invoke(Request $request, EzAiManager $ezai): JsonResponse
    {
        $body = json_decode($request->getContent(), true);
        if (! is_array($body)) {
            return response()->json(['error' => 'Bad request.'], 400);
        }
        $event = EzAiEvent::fromRequest($body);
        if ($event->name === '' || $event->eventId === '' || $event->ctx->accountId === '' || $event->ctx->userId === '') {
            return response()->json(['error' => 'Bad request.'], 400);
        }
        if (! $ezai->handlesEvents()) {
            Log::error('EZ AI shop event received, but no handler is set: call EzAi::handleEventsUsing() in a service provider.');

            return response()->json(['message' => 'Events are not set up.'], 500);
        }
        try {
            $ezai->enterAccount($event->ctx);
            $result = $ezai->handleEvent($event);

            return response()->json((object) $result->toArray(), $result->status());
        } catch (Throwable $e) {
            Log::error('EZ AI shop event failed', ['event' => $event->name, 'shopper' => $event->ctx->userId, 'error' => $e->getMessage()]);

            return response()->json(['message' => 'Internal error.'], 500);
        } finally {
            $ezai->leaveAccount($event->ctx);
        }
    }
}
