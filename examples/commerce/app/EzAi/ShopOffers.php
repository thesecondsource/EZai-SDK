<?php

namespace App\EzAi;

use App\Models\Offer;
use EzAi\Laravel\Commerce\Tools\GetOffers;
use EzAi\Laravel\Tools\EzAiContext;

/** get_offers: current offers, vendor- or platform-funded. */
class ShopOffers extends GetOffers
{
    public function handle(array $args, EzAiContext $ctx): array
    {
        return Offer::active()->forCountry($ctx->country)->take(5)->get()
            ->map(fn ($o) => ['title' => $o->title, 'discount' => $o->label, 'until' => $o->ends_at?->toDateString(), 'product_ids' => $o->product_ids])
            ->all();
    }
}
