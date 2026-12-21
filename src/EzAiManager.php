<?php

namespace EzAi\Laravel;

use Closure;
use EzAi\Laravel\Commerce\EzAiEvent;
use EzAi\Laravel\Commerce\EzAiEventResult;
use EzAi\Laravel\Partner\PartnerClient;
use EzAi\Laravel\Tools\EzAiContext;
use EzAi\Laravel\Tools\ToolRegistry;

/** What the EzAi facade calls. */
class EzAiManager
{
    private ?Closure $enter = null;
    private ?Closure $leave = null;
    private ?Closure $usage = null;
    private ?Closure $events = null;

    public function __construct(private Client $client, private ToolRegistry $tools, private array $config, private PartnerClient $partner)
    {
    }

    public function client(): Client
    {
        return $this->client;
    }

    /** For a platform whose own tenants use the EZ AI inbox: their workspaces, channels and embedded pages. */
    public function partner(): PartnerClient
    {
        return $this->partner;
    }

    /** Start building a support chat session for a signed-in user. */
    public function session(): SessionBuilder
    {
        return new SessionBuilder($this->client);
    }

    /**
     * This workspace's AI replies in the current period, from its EZ AI plan: ['plan', 'periodEnd', 'included', 'used', 'remaining',
     * 'payAsYouGo', 'unlimited'].
     */
    public function usage(): array
    {
        return $this->client->usage();
    }

    /** Announce an industry type to EZ AI (call it when your admin creates or renames one). */
    public function profile(string $key, string $name): array
    {
        return $this->client->ensureProfile($key, $name);
    }

    /** Push the configured tools (and the tools endpoint) to EZ AI. */
    public function sync(?string $endpoint = null): array
    {
        return $this->client->syncTools($this->tools->definitions(), $endpoint ?? $this->toolsEndpoint());
    }

    public function toolsEndpoint(): string
    {
        $ep = (string) ($this->config['tools_endpoint'] ?? '');

        return $ep !== '' ? $ep : url($this->config['tools_path'] ?? '/ezai/tools');
    }

    /** The usage address EZ AI derives from the tools address: its last "/tools" replaced by "/usage". */
    public function usagePath(): string
    {
        $path = (string) ($this->config['tools_path'] ?? '/ezai/tools');
        $usage = preg_replace('#/tools/?$#', '/usage', $path, 1, $n);
        if ($n !== 1) {
            throw new EzAiException("tools_path ({$path}) must end in /tools: EZ AI sends the usage check to the same address with /usage.");
        }

        return $usage;
    }

    /**
     * Answers EZ AI's usage check, sent before the AI answers each user message: does this account's plan on your platform still
     * allow chats?
     * $check receives the EzAiContext (account, user) and the message id, and returns EzAiUsage::allow($remaining) or
     * EzAiUsage::deny($message, $remaining) when the account's plan is used up (true/false also work). Count each message id once: EZ AI sends the same id again when it retries
     * the same message, and that must not use a second chat. It runs inside the account (see resolveAccountUsing()).
     */
    public function checkUsageUsing(Closure $check): void
    {
        $this->usage = $check;
    }

    /** @internal */
    public function checksUsage(): bool
    {
        return $this->usage !== null;
    }

    /** @internal */
    public function checkUsage(EzAiContext $ctx, string $messageId): EzAiUsage
    {
        $r = ($this->usage)($ctx, $messageId);
        if ($r instanceof EzAiUsage) {
            return $r;
        }
        if ($r === true) {
            return EzAiUsage::allow();
        }
        if ($r === false) {
            return EzAiUsage::deny("You have no chats left. Please upgrade your plan to continue.");
        }
        throw new EzAiException('The checkUsageUsing() callback must return EzAiUsage or a bool.');
    }

    /**
     * Commerce: answers shop events from the chat (a card's Add to cart, a product opened, a page view sent with EZAI.event()). $handler
     * receives an EzAiEvent and returns an EzAiEventResult: ok() with the cart (and a note), or refuse($message) - the shopper sees it.
     * Register the route with Route::ezaiEvents().
     */
    public function handleEventsUsing(Closure $handler): void
    {
        $this->events = $handler;
    }

    /** @internal */
    public function handlesEvents(): bool
    {
        return $this->events !== null;
    }

    /** @internal */
    public function handleEvent(EzAiEvent $event): EzAiEventResult
    {
        $r = ($this->events)($event);
        if ($r instanceof EzAiEventResult) {
            return $r;
        }
        if ($r === null || $r === true) {
            return EzAiEventResult::ok();
        }
        throw new EzAiException('The handleEventsUsing() callback must return EzAiEventResult (or nothing).');
    }

    /** The events address EZ AI derives from the tools address: its last "/tools" replaced by "/events". */
    public function eventsPath(): string
    {
        $path = (string) ($this->config['tools_path'] ?? '/ezai/tools');
        $events = preg_replace('#/tools/?$#', '/events', $path, 1, $n);
        if ($n !== 1) {
            throw new EzAiException("tools_path ({$path}) must end in /tools: EZ AI sends shop events to the same address with /events.");
        }

        return $events;
    }

    /**
     * Commerce: writes an order update into a shopper's chat ($threadId from the session you started for them). $kind: order.placed,
     * order.paid, order.shipped, order.delivered, order.cancelled or info.
     */
    public function note(string $threadId, string $kind, string $text): array
    {
        return $this->client->postNote($threadId, $kind, $text);
    }

    /**
     * Run before every tool and usage check: switch to the account's data (for example `tenancy()->initialize($ctx->accountId)` with
     * stancl/tenancy). $leave runs afterwards (for example `tenancy()->end()`).
     */
    public function resolveAccountUsing(Closure $enter, ?Closure $leave = null): void
    {
        $this->enter = $enter;
        $this->leave = $leave;
    }

    /** @internal */
    public function enterAccount(EzAiContext $ctx): void
    {
        if ($this->enter) {
            ($this->enter)($ctx);
        }
    }

    /** @internal */
    public function leaveAccount(EzAiContext $ctx): void
    {
        if ($this->leave) {
            ($this->leave)($ctx);
        }
    }
}
