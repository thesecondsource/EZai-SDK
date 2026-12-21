<?php

namespace EzAi\Laravel\View;

/** <x-ezai-inbox :embed="$embed" /> */
class InboxComponent extends EmbedComponent
{
    protected string $page = 'inboxUrl';

    public string $frameTitle = 'Inbox';
}
