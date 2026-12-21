<?php

namespace EzAi\Laravel\Commerce\Tools;

use EzAi\Laravel\Tools\EzAiTool;

/**
 * product_detail (commerce): one product, for the AI's questions and for the chat's detail view. Return EzAiResult with the facts
 * (sizes in stock, material, delivery) and EzAiDisplay::product($item) with its images and description.
 */
abstract class ProductDetail extends EzAiTool
{
    public string $name = 'product_detail';
    public string $description = "One product's details: price, sizes and stock, material, care, delivery and returns. Use it to answer questions about a product.";
    public array $params = [
        'product_id' => ['type' => 'string', 'description' => 'The product id from a product card or a search result', 'required' => true],
    ];
    public array $roles = ['customer'];
}
