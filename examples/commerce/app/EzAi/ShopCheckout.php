<?php

namespace App\EzAi;

use App\Models\Cart;
use EzAi\Laravel\Commerce\EzAiDisplay;
use EzAi\Laravel\Commerce\EzAiResult;
use EzAi\Laravel\Commerce\Tools\CreateCheckout;
use EzAi\Laravel\Tools\EzAiContext;
use EzAi\Laravel\Tools\EzAiToolException;

/** create_checkout: the checkout page of the shopper's cart, as a "Pay now" button. */
class ShopCheckout extends CreateCheckout
{
    public function handle(array $args, EzAiContext $ctx): EzAiResult
    {
        $cart = Cart::forShopper($ctx->shopperId());
        if ($cart->isEmpty()) {
            throw EzAiToolException::invalid('The cart is empty.');
        }

        return EzAiResult::make(['items' => $cart->count(), 'total' => $cart->total(), 'currency' => $cart->currency])
            ->display(EzAiDisplay::action('Pay now', route('checkout', ['cart' => $cart->id])));
    }
}
