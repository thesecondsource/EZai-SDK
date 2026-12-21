<?php

namespace App\Http\Controllers;

use EzAi\Laravel\Facades\EzAi;
use Illuminate\Http\Request;

/** GET /inbox and GET /inbox/channels, behind your own login. The same addresses answer the component's `refresh` with JSON. */
class InboxController
{
    public function inbox(Request $request)
    {
        return $this->page($request, 'inbox');
    }

    public function channels(Request $request)
    {
        abort_unless($request->user()->is_owner, 403);

        return $this->page($request, 'channels');
    }

    private function page(Request $request, string $view)
    {
        $user = $request->user();   // the tenant comes from your login, never from the request's input
        $embed = EzAi::partner()->embed($user->tenant_id, $user->id, $user->name, $user->is_owner ? 'owner' : 'agent');

        return $request->expectsJson() ? response()->json($embed) : view($view, compact('embed'));
    }
}
