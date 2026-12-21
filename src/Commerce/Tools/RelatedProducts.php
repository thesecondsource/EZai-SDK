<?php

namespace EzAi\Laravel\Commerce\Tools;

use EzAi\Laravel\Tools\EzAiTool;

/**
 * related_products (commerce): what goes with a product, for the cross-sell after a cart add ("party shoe" -> "party dress").
 * Return EzAiResult with the matches (and what kind they are) and EzAiDisplay::products($matches).
 */
abstract class RelatedProducts extends EzAiTool
{
    public string $name = 'related_products';
    public string $description = 'Products that go well with a product the shopper chose (for example a party dress for party shoes). Returns the best matches and what kind of item they are.';
    public array $params = [
        'product_id' => ['type' => 'string', 'description' => 'The product the shopper chose', 'required' => true],
    ];
    public array $roles = ['customer'];
}
