<?php

namespace EzAi\Laravel\Commerce\Tools;

use EzAi\Laravel\Tools\EzAiTool;

/**
 * search_products (commerce): the shopper's wish in, your best matches out. Return EzAiResult with the top matches as data (names,
 * prices, why they fit) and EzAiDisplay::products($top, EzAiDisplay::more($query, $total)) - rank them yourself (for example by
 * a Bayesian average of the ratings); the chat shows the first three as cards, See more lists the rest through ListProducts.
 */
abstract class SearchProducts extends EzAiTool
{
    public string $name = 'search_products';
    public string $description = "Search the shop's products for what the shopper wants. Returns the best matches, ranked by the shop; they are shown to the shopper as product cards with a See more button.";
    public array $params = [
        'query' => ['type' => 'string', 'description' => 'What the shopper is looking for, in search words (for example "black party shoe for men")', 'required' => true],
        'max_price' => ['type' => 'number', 'description' => 'Highest price the shopper wants to pay, in their currency'],
        'size' => ['type' => 'string', 'description' => 'Size the shopper needs, when they said it'],
    ];
    public array $roles = ['customer'];
}
