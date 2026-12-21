<?php

namespace EzAi\Laravel;

use Illuminate\Http\Client\PendingRequest;

/**
 * Server-to-server client for the EZ AI SDK API. Every call carries the SDK key; nothing here may run in a browser.
 */
class Client extends ApiClient
{
    private function request(): PendingRequest
    {
        return $this->requestTo($this->config['base_url'] ?? null, $this->config['sdk_key'] ?? null,
            'EZ AI is not configured: set EZAI_BASE_URL and EZAI_SDK_KEY.');
    }

    /** Checks the key and returns the workspace slug. */
    public function ping(): array
    {
        return $this->check($this->request()->get('/ping'), 'ping');
    }

    /**
     * This workspace's AI replies in the current period: plan, periodEnd, included, used, remaining, payAsYouGo, unlimited.
     */
    public function usage(): array
    {
        return $this->check($this->request()->get('/usage'), 'usage');
    }

    /** Starts (or resumes) the support chat of one user. See SessionBuilder for the fields. */
    public function startSession(array $payload): Session
    {
        return Session::fromArray($this->check($this->request()->post('/sessions', $payload), 'session'), $this->config);
    }

    /** Announces an industry type (created or renamed). Its prompt is written in the EZ AI dashboard. */
    public function ensureProfile(string $key, string $name): array
    {
        return $this->check($this->request()->put('/profiles/'.rawurlencode($key), ['name' => $name]), 'profile');
    }

    public function profiles(): array
    {
        return $this->check($this->request()->get('/profiles'), 'profiles');
    }

    /**
     * Commerce: writes an order update into a shopper's chat ($threadId: Session::$threadId). $kind: order.placed, order.paid,
     * order.shipped, order.delivered, order.cancelled or info. The shopper sees it; the AI reads it (a placed or paid order ends the
     * selling).
     */
    public function postNote(string $threadId, string $kind, string $text): array
    {
        return $this->check($this->request()->post('/threads/'.rawurlencode($threadId).'/notes', ['kind' => $kind, 'text' => $text]), 'note');
    }

    /**
     * Replaces the workspace's tool list with these definitions (see EzAiTool::definition()) and, when given, the endpoint.
     */
    public function syncTools(array $definitions, ?string $endpoint = null): array
    {
        $body = ['tools' => array_values($definitions)];
        if ($endpoint !== null) {
            $body['endpoint'] = $endpoint;
        }

        return $this->check($this->request()->put('/tools', $body), 'tool sync');
    }
}
