<?php

namespace App\Providers;

use EzAi\Laravel\Facades\EzAi;
use EzAi\Laravel\Tools\EzAiContext;
use Illuminate\Support\ServiceProvider;

/** Register in bootstrap/providers.php. */
class EzAiServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Every tool runs inside the account's tenant (stancl/tenancy shown; use your own tenancy switch if different).
        // $ctx->accountId is the id you passed to ->account() when the chat started, signed by EZ AI - never chosen by the AI.
        EzAi::resolveAccountUsing(
            fn (EzAiContext $ctx) => tenancy()->initialize($ctx->accountId),
            fn () => tenancy()->end(),
        );

        // When your admin creates or renames an industry type, tell EZ AI (its prompt is then written in the EZ AI dashboard).
        // \App\Models\IndustryType::saved(fn ($t) => EzAi::profile($t->key, $t->name));
    }
}
