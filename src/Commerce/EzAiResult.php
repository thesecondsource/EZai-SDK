<?php

namespace EzAi\Laravel\Commerce;

/**
 * A tool's answer with something to show (commerce): the AI reads $data, the chat shows $display (see EzAiDisplay).
 *
 *   return EzAiResult::make(['total' => 37, 'top' => $names])->display(EzAiDisplay::products($cards, EzAiDisplay::more('party shoe', 37)));
 */
class EzAiResult
{
    private ?array $display = null;

    public function __construct(public readonly array $data)
    {
    }

    public static function make(array $data): self
    {
        return new self($data);
    }

    public function display(array $display): self
    {
        $this->display = $display;

        return $this;
    }

    public function toArray(): array
    {
        $out = ['data' => $this->data];
        if ($this->display !== null) {
            $out['display'] = $this->display;
        }

        return $out;
    }
}
