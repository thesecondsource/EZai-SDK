<?php

namespace EzAi\Laravel\Commerce;

/**
 * What the chat shows under the AI's reply (commerce). Return it from a tool with EzAiResult::make($data)->display(...):
 *
 *   EzAiDisplay::products($items, more: EzAiDisplay::more('party shoe', total: 37))  product cards (the chat shows three)
 *   EzAiDisplay::product($item)                                                       one product in detail
 *   EzAiDisplay::action('Pay now', $checkoutUrl)                                      a button (your own sites only)
 *   EzAiDisplay::choices(['Yes, show me', 'No thanks'])                               quick replies
 *
 * An item: ['id', 'name', 'price' (59.90, the main unit), 'compareAt', 'currency' ('USD'), 'image' (https), 'images' (detail),
 * 'rating' (0-5), 'reviews', 'variants' (['40', '41']), 'vendor', 'stock', 'url' (your site), 'description' (detail), 'badge'].
 * EZ AI checks everything: links that are not on the sites listed in Settings > SDK integration are dropped.
 */
class EzAiDisplay
{
    public static function products(array $items, ?array $more = null): array
    {
        return array_filter(['kind' => 'products', 'items' => array_values($items), 'more' => $more], fn ($v) => $v !== null);
    }

    /** A See more page (list_products): its items, the page number, and whether there is a next page. */
    public static function page(array $items, int $page, bool $hasMore): array
    {
        return ['kind' => 'products', 'items' => array_values($items), 'page' => $page, 'hasMore' => $hasMore];
    }

    /** See more: the query your list_products tool lists with, how many there are, and your own "view all" page. */
    public static function more(string $query, ?int $total = null, ?string $label = null, ?string $url = null): array
    {
        return array_filter(['query' => $query, 'total' => $total, 'label' => $label, 'url' => $url], fn ($v) => $v !== null);
    }

    public static function product(array $item): array
    {
        return ['kind' => 'product', 'item' => $item];
    }

    public static function action(string $label, string $url, string $style = 'primary'): array
    {
        return ['kind' => 'action', 'label' => $label, 'url' => $url, 'style' => $style];
    }

    /** @param array<int, string|array{label: string, code?: string}> $choices */
    public static function choices(array $choices): array
    {
        $items = array_map(fn ($c) => is_array($c) ? $c : ['label' => (string) $c], array_values($choices));

        return ['kind' => 'choices', 'items' => $items];
    }
}
