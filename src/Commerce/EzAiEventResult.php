<?php

namespace EzAi\Laravel\Commerce;

/**
 * Your answer to a shop event (commerce).
 *
 *   return EzAiEventResult::ok()->cart($cart->count(), $cart->total(), 'USD', route('cart'))->note('Party shoe (42) added to your cart');
 *   return EzAiEventResult::refuse('Size 44 is out of stock.');   // the shopper sees your words, nothing is added
 *
 * The cart shows above the chat's input; the note goes into the chat (the AI reads it and, for a cart add, congratulates the shopper
 * and suggests something that goes with it).
 */
class EzAiEventResult
{
    private ?array $cart = null;
    private ?string $note = null;
    private ?array $display = null;

    private function __construct(public readonly ?string $refusal = null)
    {
    }

    public static function ok(): self
    {
        return new self();
    }

    public static function refuse(string $message): self
    {
        return new self($message);
    }

    /** The cart after the event: item count, total in the main unit (118.00), ISO currency, and your cart page. */
    public function cart(int $count, float $total, ?string $currency = null, ?string $url = null): self
    {
        $this->cart = array_filter(['count' => $count, 'total' => $total, 'currency' => $currency, 'url' => $url], fn ($v) => $v !== null);

        return $this;
    }

    public function note(string $note): self
    {
        $this->note = $note;

        return $this;
    }

    public function display(array $display): self
    {
        $this->display = $display;

        return $this;
    }

    public function status(): int
    {
        return $this->refusal === null ? 200 : 422;
    }

    public function toArray(): array
    {
        if ($this->refusal !== null) {
            return ['error' => $this->refusal];
        }

        return array_filter(['cart' => $this->cart, 'note' => $this->note, 'display' => $this->display], fn ($v) => $v !== null);
    }
}
