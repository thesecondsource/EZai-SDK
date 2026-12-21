<?php

namespace App\EzAi;

use App\Models\Product;
use EzAi\Laravel\Commerce\EzAiDisplay;
use EzAi\Laravel\Commerce\EzAiResult;
use EzAi\Laravel\Commerce\Tools\ListProducts;
use EzAi\Laravel\Tools\EzAiContext;

/** list_products: one See more page (the chat widget calls it). */
class ShopList extends ListProducts
{
    public function handle(array $args, EzAiContext $ctx): EzAiResult
    {
        $page = Product::search($args['query'])->inStock()->rankedByReviews()->paginate(24, page: (int) ($args['page'] ?? 1));

        return EzAiResult::make(['total' => $page->total()])
            ->display(EzAiDisplay::page($page->map(fn ($p) => ShopCard::of($p, $ctx))->all(), $page->currentPage(), $page->hasMorePages()));
    }
}
