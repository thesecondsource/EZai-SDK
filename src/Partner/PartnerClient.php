<?php

namespace EzAi\Laravel\Partner;

use EzAi\Laravel\ApiClient;
use Illuminate\Http\Client\PendingRequest;

/**
 * For a platform whose own tenants use the EZ AI inbox: one workspace per tenant, addressed by YOUR tenant id. Reached through
 * EzAi::partner(). Every call throws EzAiException when EZ AI refuses it.
 */
class PartnerClient extends ApiClient
{
    private function request(): PendingRequest
    {
        return $this->requestTo($this->config['partner']['url'] ?? null, $this->config['partner']['key'] ?? null,
            'The EZ AI partner API is not configured: set EZAI_PARTNER_URL and EZAI_PARTNER_KEY.');
    }

    private static function path(string|int $tenantId, string ...$rest): string
    {
        return '/workspaces/'.implode('/', array_map('rawurlencode', [(string) $tenantId, ...$rest]));
    }

    /** Checks the key: ['ok' => true, 'partner' => your name]. */
    public function ping(): array
    {
        return $this->check($this->request()->get('/ping'), 'partner ping');
    }

    /** The AI replies all your workspaces share in the current period. */
    public function usage(): array
    {
        return $this->check($this->request()->get('/usage'), 'partner usage');
    }

    /**
     * Creates the workspace of one of your tenants, or returns the one it has, unchanged. Safe to call again.
     *
     * @param string|null $contactEmail where the workspace's alerts go
     * @param bool $aiAllowed whether the tenant may switch the AI on; false = its team answers everything
     */
    public function createWorkspace(string|int $tenantId, string $name, ?string $contactEmail = null, bool $aiAllowed = false): array
    {
        $body = ['name' => $name, 'aiAllowed' => $aiAllowed] + ($contactEmail ? ['contactEmail' => $contactEmail] : []);

        return $this->check($this->request()->put(self::path($tenantId), $body), 'workspace create');
    }

    public function workspace(string|int $tenantId): array
    {
        return $this->check($this->request()->get(self::path($tenantId)), 'workspace');
    }

    /** One page of your workspaces: ['workspaces' => [...], 'next' => the $after of the next page, null on the last]. */
    public function workspaces(?string $after = null, int $limit = 50): array
    {
        return $this->check($this->request()->get('/workspaces', array_filter(['after' => $after, 'limit' => $limit])), 'workspaces');
    }

    public function renameWorkspace(string|int $tenantId, string $name): array
    {
        return $this->change($tenantId, ['name' => $name]);
    }

    /** Allows or blocks the AI in one workspace. While allowed, the tenant switches it on or off itself. */
    public function allowAi(string|int $tenantId, bool $allowed = true): array
    {
        return $this->change($tenantId, ['aiAllowed' => $allowed]);
    }

    /** Locks a workspace, open inbox pages included. Nothing is deleted. */
    public function suspendWorkspace(string|int $tenantId): array
    {
        return $this->change($tenantId, ['status' => 'suspended']);
    }

    public function resumeWorkspace(string|int $tenantId): array
    {
        return $this->change($tenantId, ['status' => 'active']);
    }

    private function change(string|int $tenantId, array $fields): array
    {
        return $this->check($this->request()->patch(self::path($tenantId), $fields), 'workspace update');
    }

    /**
     * The inbox and channel page for one signed-in person of the tenant. Call it each time you render the page.
     *
     * @param string $role 'owner' (inbox and channel page) or 'agent' (inbox only)
     */
    public function embed(string|int $tenantId, string|int $userId, string $userName, string $role = 'agent'): Embed
    {
        $body = ['user' => ['id' => (string) $userId, 'name' => $userName], 'role' => $role];

        return Embed::fromArray($this->check($this->request()->post(self::path($tenantId, 'embed-session'), $body), 'embed session'));
    }

    /** Someone left the tenant: their open pages stop working and their conversations become unassigned. */
    public function removeUser(string|int $tenantId, string|int $userId): void
    {
        $this->check($this->request()->delete(self::path($tenantId, 'users', (string) $userId)), 'user removal');
    }

    /** What is connected: 'facebook', 'instagram', 'whatsapp', and 'webchat' with the script tag for the tenant's own website. */
    public function channels(string|int $tenantId): array
    {
        return $this->check($this->request()->get(self::path($tenantId, 'channels')), 'channels');
    }

    /**
     * For a Connect button of your own (the channel page has one built in): an address to open in a new window at once. It works one
     * time, for one minute. The window comes back to $returnUrl, on one of your registered sites, with ezai_channel and ezai_result added.
     *
     * @param string $channel 'facebook' (with Instagram) or 'whatsapp'
     */
    public function connectUrl(string|int $tenantId, string $channel, string $returnUrl): string
    {
        return $this->check($this->request()->post(self::path($tenantId, 'connect-link'), ['channel' => $channel, 'returnUrl' => $returnUrl]), 'connect link')['url'];
    }

    /** @param string $channel 'facebook' (with Instagram) or 'whatsapp' */
    public function disconnect(string|int $tenantId, string $channel): void
    {
        $this->check($this->request()->delete(self::path($tenantId, 'channels', $channel)), 'disconnect');
    }
}
