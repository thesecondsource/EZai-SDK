<?php

namespace EzAi\Laravel;

/**
 * Support desk: EzAi::session()->user($id, $name, $email, 'owner')->account($tenantId, $tenantName, 'pharmacy')->start()
 * Shop (commerce): EzAi::session()->customer($user->id, $user->name, $user->email)->account('shop', 'My Shop')->start()
 *                  EzAi::session()->guest($guestId)->account('shop', 'My Shop')->country('BD')->currency('BDT')->start()
 */
class SessionBuilder
{
    private array $user = [];
    private array $account = [];
    private array $context = [];
    private ?string $locale = null;
    private ?string $country = null;
    private ?string $currency = null;

    public function __construct(private Client $client)
    {
    }

    /** The signed-in user. $role is "owner" or "staff" (map your own roles onto these two), or "customer" for a shop's shopper. */
    public function user(string|int $id, ?string $name = null, ?string $email = null, string $role = 'staff'): self
    {
        $this->user = array_filter(['id' => (string) $id, 'name' => $name, 'email' => $email, 'role' => $role], fn ($v) => $v !== null);

        return $this;
    }

    /**
     * A signed-in shopper (commerce). $mergeFrom: the guest id they had before signing in (for example the guest cookie), so the chat
     * they started as a guest stays theirs.
     */
    public function customer(string|int $id, ?string $name = null, ?string $email = null, string|int|null $mergeFrom = null): self
    {
        $this->user = array_filter(
            ['id' => (string) $id, 'name' => $name, 'email' => $email, 'role' => 'customer', 'mergeFrom' => $mergeFrom === null ? null : (string) $mergeFrom],
            fn ($v) => $v !== null && $v !== '',
        );

        return $this;
    }

    /** A shopper who has not signed in (commerce). $guestId must stay the same across their visits, for example a long-lived cookie. */
    public function guest(string $guestId): self
    {
        $this->user = ['id' => $guestId, 'role' => 'customer', 'guest' => true];

        return $this;
    }

    /** The shopper's country, ISO 3166-1 alpha-2 ("US", "BD"). Commerce only. */
    public function country(?string $country): self
    {
        $this->country = $country;

        return $this;
    }

    /** The currency prices are shown in, ISO 4217 ("USD", "BDT"). Commerce only. */
    public function currency(?string $currency): self
    {
        $this->currency = $currency;

        return $this;
    }

    /** The business (your tenant) the user works in, and its industry type id. */
    public function account(string|int $id, ?string $name = null, ?string $industry = null, ?string $industryName = null): self
    {
        $this->account = array_filter(['id' => (string) $id, 'name' => $name, 'industry' => $industry, 'industryName' => $industryName], fn ($v) => $v !== null);

        return $this;
    }

    /** Up to 10 short facts the AI may use (plan, city, branches, ...): strings, numbers or booleans. */
    public function context(array $facts): self
    {
        $this->context = $facts;

        return $this;
    }

    public function locale(?string $locale): self
    {
        $this->locale = $locale;

        return $this;
    }

    public function payload(): array
    {
        if (empty($this->user['id']) || empty($this->account['id'])) {
            throw new EzAiException('EzAi::session() needs ->user(...) and ->account(...).');
        }
        $p = ['user' => $this->user, 'account' => $this->account];
        if ($this->context) {
            $p['context'] = $this->context;
        }
        if ($this->locale) {
            $p['locale'] = $this->locale;
        }
        if ($this->country) {
            $p['country'] = $this->country;
        }
        if ($this->currency) {
            $p['currency'] = $this->currency;
        }

        return $p;
    }

    public function start(): Session
    {
        return $this->client->startSession($this->payload());
    }
}
