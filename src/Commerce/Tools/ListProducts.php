<?php

namespace EzAi\Laravel\Commerce\Tools;

use EzAi\Laravel\Tools\EzAiTool;

/**
 * list_products (commerce): one See more page. The chat widget calls it (never the AI) with the query your SearchProducts put in
 * EzAiDisplay::more(). Return EzAiResult with EzAiDisplay::page($items, $page, $hasMore); up to 24 items a page.
 */
abstract class ListProducts extends EzAiTool
{
    public string $name = 'list_products';
    public string $description = 'One page of products for a See more list in the chat (called by the chat widget, not the AI).';
    public array $params = [
        'query' => ['type' => 'string', 'description' => 'The See more query', 'required' => true],
        'page' => ['type' => 'integer', 'description' => 'Page number, from 1'],
    ];
    public array $roles = ['customer'];
}
