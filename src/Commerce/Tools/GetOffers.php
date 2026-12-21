<?php

namespace EzAi\Laravel\Commerce\Tools;

use EzAi\Laravel\Tools\EzAiTool;

/**
 * get_offers (commerce): current offers the shopper can use - vendor- or platform-funded. Return them as data (what, the discount,
 * until when, which products); the AI mentions the best one and shows it when the shopper wants to see it.
 */
abstract class GetOffers extends EzAiTool
{
    public string $name = 'get_offers';
    public string $description = "The shop's current offers the shopper can use: what is discounted, by how much, and until when.";
    public array $params = [];
    public array $roles = ['customer'];
}
