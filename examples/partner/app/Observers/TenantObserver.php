<?php

namespace App\Observers;

use App\Models\Tenant;
use EzAi\Laravel\Facades\EzAi;

/** Keeps each tenant's EZ AI workspace in step with your own tenant. On a busy platform, do these calls in a queued job. */
class TenantObserver
{
    public function created(Tenant $tenant): void
    {
        EzAi::partner()->createWorkspace($tenant->id, $tenant->name, $tenant->email, (bool) $tenant->ai_allowed);
    }

    public function updated(Tenant $tenant): void
    {
        if ($tenant->wasChanged('ai_allowed')) {   // the switch in your platform admin
            EzAi::partner()->allowAi($tenant->id, (bool) $tenant->ai_allowed);
        }
        if ($tenant->wasChanged('active')) {
            $tenant->active ? EzAi::partner()->resumeWorkspace($tenant->id) : EzAi::partner()->suspendWorkspace($tenant->id);
        }
    }
}
