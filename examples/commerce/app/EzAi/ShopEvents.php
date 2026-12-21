<?php

namespace App\EzAi;

use App\Models\Cart;
use App\Models\Product;
use EzAi\Laravel\Commerce\EzAiEvent;
use EzAi\Laravel\Commerce\EzAiEventResult;

/** In a service provider: EzAi::handleEventsUsing(fn ($event) => app(ShopEvents::class)($event)); - shop events from the chat. */
class ShopEvents
{
    public function __invoke(EzAiEvent $e): EzAiEventResult
    {
        $cart = Cart::forShopper($e->ctx->shopperId());
        switch ($e->name) {
            case 'cart.add':
                $product = Product::find($e->productId());
                if (! $product || ! $product->hasStock($e->variant())) {
                    return EzAiEventResult::refuse('Sorry, that size is out of stock.');
                }
                $cart->addOnce($e->eventId, $product, $e->variant(), $e->quantity()); // count each event id once
                $note = $product->name.($e->variant() ? " ({$e->variant()})" : '').' added to your cart';
                break;
            case 'cart.remove':
                $cart->remove($e->productId(), $e->variant());
                $note = 'Removed from your cart';
                break;
            default:
                $note = null; // page.view, product.view, more.open, checkout.open: nothing to change
        }
        $result = EzAiEventResult::ok()->cart($cart->count(), $cart->total(), $cart->currency, route('cart'));

        return $note ? $result->note($note) : $result;
    }
}
