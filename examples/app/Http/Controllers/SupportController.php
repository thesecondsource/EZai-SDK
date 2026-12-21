<?php

namespace App\Http\Controllers;

use EzAi\Laravel\Facades\EzAi;
use Illuminate\Http\Request;

class SupportController
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $tenant = tenant();   // the signed-in user's business

        $session = EzAi::session()
            ->user($user->id, $user->name, $user->email, $user->is_owner ? 'owner' : 'staff')
            ->account($tenant->id, $tenant->name, $tenant->industry_key, $tenant->industry_name)
            ->context([
                'plan' => $tenant->plan,
                'currency' => $tenant->currency,
                'branches' => $tenant->branches_count,
            ])
            ->locale(app()->getLocale())
            ->start();

        return view('support', compact('session'));
    }
}
