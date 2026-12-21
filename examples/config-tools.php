<?php

// In config/ezai.php (after `php artisan vendor:publish --tag=ezai-config`):
return [
    'tools' => [
        App\EzAi\SalesSummary::class,
        App\EzAi\DueInvoices::class,
        App\EzAi\ExpiryReport::class,
    ],
];
