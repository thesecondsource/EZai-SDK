<?php

namespace App\EzAi;

use App\Models\Product;
use EzAi\Laravel\Commerce\EzAiDisplay;
use EzAi\Laravel\Commerce\EzAiResult;
use EzAi\Laravel\Commerce\Tools\RelatedProducts;
use EzAi\Laravel\Tools\EzAiContext;

/** related_products: what goes with the chosen product (curated "goes with" links first, then bought-together). */
class ShopRelated extends RelatedProducts
{
    public function handle(array $args, EzAiContext $ctx): EzAiResult
    {
        $matches = Product::findOrFail($args['product_id'])->goesWith()->inStock()->take(6)->get();

        return EzAiResult::make([
            'matches' => $matches->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'kind' => $p->category->name, 'price' => $p->price])->all(),
        ])->display(EzAiDisplay::products($matches->map(fn ($p) => ShopCard::of($p, $ctx))->all()));
    }
}
