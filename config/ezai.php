<?php

return [
    // The workspace's SDK address, from EZ AI > Settings > SDK integration ("API address").
    // Example: https://your-workspace.ezaiautomation.com/api/sdk/v1
    'base_url' => env('EZAI_BASE_URL'),

    // The SDK key and the signing secret, created on the same page. Keep both in .env, never in a page or an app.
    'sdk_key' => env('EZAI_SDK_KEY'),
    'signing_secret' => env('EZAI_SIGNING_SECRET'),

    // Only for a platform whose own tenants use the EZ AI inbox (EzAi::partner()). EZ AI gives you both values. Keep the key in .env.
    // Example address: https://ezaiautomation.com/api/partner/v1
    'partner' => [
        'url' => env('EZAI_PARTNER_URL'),
        'key' => env('EZAI_PARTNER_KEY'),
    ],

    // Where EZ AI sends the AI's report requests. `Route::ezaiTools()` registers this path; `ezai:sync` sends the full address
    // (APP_URL + path), or tools_endpoint when set (for example behind a proxy).
    // If your EZ AI workspace has the usage check on, it must end in /tools: the check is sent to the same address with /usage,
    // which `Route::ezaiUsage()` registers.
    'tools_path' => env('EZAI_TOOLS_PATH', '/ezai/tools'),
    'tools_endpoint' => env('EZAI_TOOLS_ENDPOINT'),

    // Your report tools: classes extending EzAi\Laravel\Tools\EzAiTool.
    'tools' => [
        // App\EzAi\SalesSummary::class,
    ],

    // A tool request older than this (seconds) is refused, so a captured request cannot be replayed later.
    'signature_tolerance' => 300,

    // HTTP timeout for calls to EZ AI (seconds).
    'timeout' => 10,
];
