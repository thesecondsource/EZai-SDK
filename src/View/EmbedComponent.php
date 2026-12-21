<?php

namespace EzAi\Laravel\View;

use EzAi\Laravel\Partner\Embed;
use Illuminate\View\Component;

/** What <x-ezai-inbox> and <x-ezai-channels> share: an iframe that asks `refresh` for a new sign-in when its own has ended. */
abstract class EmbedComponent extends Component
{
    /** The Embed property with this page's address. */
    protected string $page;

    public string $frameTitle;

    /** @param string|null $refresh an address of yours that answers with the Embed as JSON for the signed-in person */
    public function __construct(public Embed $embed, public ?string $refresh = null, public string $height = '80vh')
    {
    }

    /** An agent has no channel page: nothing is shown. */
    public function shouldRender()
    {
        return (string) $this->embed->{$this->page} !== '';
    }

    public function render()
    {
        return view('ezai::components.embed', ['src' => $this->embed->{$this->page}, 'page' => $this->page]);
    }
}
