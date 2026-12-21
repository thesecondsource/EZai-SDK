<?php

namespace EzAi\Laravel\Commerce\Tools;

use EzAi\Laravel\Tools\EzAiTool;

/**
 * create_checkout (commerce): your checkout page for the shopper's cart. Return EzAiResult with the cart summary as data and
 * EzAiDisplay::action('Pay now', $checkoutUrl) - the page must be on one of the sites listed in EZ AI. Your checkout page asks for
 * login or an email and the payment method; the chat never does.
 */
abstract class CreateCheckout extends EzAiTool
{
    public string $name = 'create_checkout';
    public string $description = "Opens checkout for the shopper's cart: returns the cart summary and shows the shopper a button to the checkout page.";
    public array $params = [];
    public array $roles = ['customer'];
}
