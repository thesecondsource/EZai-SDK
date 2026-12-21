<?php

namespace EzAi\Laravel\View;

use EzAi\Laravel\Session;
use Illuminate\View\Component;

/** <x-ezai-chat :session="$session" /> - the EZ AI chat widget for this user's support session. */
class ChatComponent extends Component
{
    public function __construct(public Session $session)
    {
    }

    public function render()
    {
        return view('ezai::components.chat');
    }
}
