<?php

namespace EzAi\Laravel\Tools;

/**
 * Who a tool request is for: the business and the user of the chat session your server started. It arrives signed with your
 * signing secret, so it can be trusted the same way as your own session.
 */
class EzAiContext
{
    public function __construct(
        public readonly string $accountId,
        public readonly string $accountName,
        public readonly string $industry,
        public readonly string $userId,
        public readonly string $userName,
        public readonly ?string $userEmail,
        public readonly string $role,
        public readonly ?string $locale,
        public readonly array $extra,
        public readonly string $threadId,
        public readonly string $requestId,
        public readonly string $messageId = '', // the user message a usage check is for ("" in tool requests)
        // Commerce: a shopper who has not signed in, and the session's country and currency (ISO codes, null when not set).
        public readonly bool $guest = false,
        public readonly ?string $country = null,
        public readonly ?string $currency = null,
    ) {
    }

    public static function fromRequest(array $body): self
    {
        $c = $body['context'] ?? [];

        return new self(
            (string) ($c['account']['id'] ?? ''),
            (string) ($c['account']['name'] ?? ''),
            (string) ($c['account']['industry'] ?? $c['profile'] ?? ''),
            (string) ($c['user']['id'] ?? ''),
            (string) ($c['user']['name'] ?? ''),
            isset($c['user']['email']) ? (string) $c['user']['email'] : null,
            (string) ($c['user']['role'] ?? ''),
            isset($c['locale']) ? (string) $c['locale'] : null,
            (array) ($c['extra'] ?? []),
            (string) ($body['threadId'] ?? ''),
            (string) ($body['requestId'] ?? ''),
            is_string($body['messageId'] ?? null) ? $body['messageId'] : '',
            (bool) ($c['user']['guest'] ?? false),
            isset($c['country']) ? (string) $c['country'] : null,
            isset($c['currency']) ? (string) $c['currency'] : null,
        );
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    /** A shop's shopper (commerce), signed in or guest. */
    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    /** The shopper's own id in your shop: their user id, or the guest id for a guest. */
    public function shopperId(): string
    {
        return $this->userId;
    }
}
