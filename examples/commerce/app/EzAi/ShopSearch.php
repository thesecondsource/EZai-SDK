<?php

namespace App\EzAi;

use App\Models\Product;
use EzAi\Laravel\Commerce\EzAiDisplay;
use EzAi\Laravel\Commerce\EzAiResult;
use EzAi\Laravel\Commerce\Tools\SearchProducts;
use EzAi\Laravel\Tools\EzAiContext;

/** search_products: the best matches, ranked by reviews, as three cards + See more. */
class ShopSearch extends SearchProducts
{
    public function handle(array $args, EzAiContext $ctx): EzAiResult
    {
        $query = Product::search($args['query'])
            ->when(isset($args['max_price']), fn ($q) => $q->where('price', '<=', $args['max_price']))
            ->inStock()
            ->rankedByReviews(); // e.g. a Bayesian average: (C * m + sum of ratings) / (C + count)

        $total = $query->count();
        $top = $query->take(10)->get();

        return EzAiResult::make([
            'total' => $total,
            'top' => $top->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'price' => $p->price, 'rating' => $p->rating, 'sizes' => $p->sizes_in_stock])->all(),
        ])->display(EzAiDisplay::products(
            $top->map(fn ($p) => ShopCard::of($p, $ctx))->all(),
            EzAiDisplay::more($args['query'], total: $total, url: route('search', ['q' => $args['query']])),
        ));
    }
}
