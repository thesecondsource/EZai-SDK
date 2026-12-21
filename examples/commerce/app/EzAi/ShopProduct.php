<?php

namespace App\EzAi;

use App\Models\Product;
use EzAi\Laravel\Commerce\EzAiDisplay;
use EzAi\Laravel\Commerce\EzAiResult;
use EzAi\Laravel\Commerce\Tools\ProductDetail;
use EzAi\Laravel\Tools\EzAiContext;

/** product_detail: one product, for the AI's answers and the chat's detail view. */
class ShopProduct extends ProductDetail
{
    public function handle(array $args, EzAiContext $ctx): EzAiResult
    {
        $p = Product::findOrFail($args['product_id']); // not found -> the AI says so

        return EzAiResult::make([
            'name' => $p->name, 'price' => $p->priceIn($ctx->currency), 'sizes_in_stock' => $p->sizes_in_stock,
            'material' => $p->material, 'delivery' => $p->deliveryTextFor($ctx->country), 'returns' => $p->vendor->return_policy,
        ])->display(EzAiDisplay::product(ShopCard::of($p, $ctx, detail: true)));
    }
}
