<?php

namespace EzAi\Laravel\Commerce;

use EzAi\Laravel\Tools\EzAiContext;

/**
 * A shop event from the chat (commerce), signed by EZ AI: what the shopper did in the chat (a card's Add to cart, See more, a product
 * opened) or on your page (widget.js EZAI.event(...)).
 *
 * $name: cart.add, cart.remove, product.view, page.view, more.open or checkout.open.
 * $payload: productId, variant, qty (1-99), name, page, categoryId, vendorId, query, title - only the ones sent.
 * $eventId: the same on a retry. EZ AI forwards each event id once, but count it once on your side too.
 */
class EzAiEvent
{
    public function __construct(
        public readonly string $name,
        public readonly string $eventId,
        public readonly array $payload,
        public readonly EzAiContext $ctx,
    ) {
    }

    public static function fromRequest(array $body): self
    {
        return new self(
            (string) ($body['event'] ?? ''),
            (string) ($body['eventId'] ?? ''),
            is_array($body['payload'] ?? null) ? $body['payload'] : [],
            EzAiContext::fromRequest($body),
        );
    }

    public function productId(): ?string
    {
        return isset($this->payload['productId']) ? (string) $this->payload['productId'] : null;
    }

    public function variant(): ?string
    {
        return isset($this->payload['variant']) ? (string) $this->payload['variant'] : null;
    }

    public function quantity(): int
    {
        return (int) ($this->payload['qty'] ?? 1);
    }
}
