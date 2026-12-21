<?php

namespace App\EzAi;

use App\Models\Product;
use EzAi\Laravel\Tools\EzAiContext;

/** One product as a card in the chat. Prices in the shopper's currency, in the main unit (59.90). */
class ShopCard
{
    public static function of(Product $p, EzAiContext $ctx, bool $detail = false): array
    {
        $card = [
            'id' => (string) $p->id,
            'name' => $p->name,
            'price' => $p->priceIn($ctx->currency),
            'compareAt' => $p->compareAtIn($ctx->currency),
            'currency' => $ctx->currency ?? 'USD',
            'image' => $p->image_url,
            'rating' => $p->rating,
            'reviews' => $p->reviews_count,
            'variants' => $p->sizes_in_stock,
            'vendor' => $p->vendor->name,
            'url' => route('product', $p),
            'badge' => $p->offer?->label, // "50% off"
        ];
        if ($detail) {
            $card['images'] = $p->gallery_urls;
            $card['description'] = $p->description;
        }

        return $card;
    }
}
