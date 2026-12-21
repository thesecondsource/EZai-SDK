<?php

namespace EzAi\Laravel\View;

/** <x-ezai-channels :embed="$embed" /> */
class ChannelsComponent extends EmbedComponent
{
    protected string $page = 'channelsUrl';

    public string $frameTitle = 'Channels';
}
