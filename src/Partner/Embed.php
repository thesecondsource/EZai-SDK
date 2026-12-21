<?php

namespace EzAi\Laravel\Partner;

/**
 * The signed-in pages for one person: hand it to <x-ezai-inbox> or <x-ezai-channels>. The addresses carry a sign-in, so put them only
 * in that person's own page. As JSON it is what the components' `refresh` address must answer.
 */
class Embed implements \JsonSerializable
{
    public function __construct(
        public readonly string $inboxUrl,
        public readonly ?string $channelsUrl, // null for an agent
        public readonly string $expiresAt,
    ) {
    }

    public static function fromArray(array $a): self
    {
        return new self((string) ($a['inboxUrl'] ?? ''), $a['channelsUrl'] ?? null, (string) ($a['expiresAt'] ?? ''));
    }

    public function jsonSerialize(): array
    {
        return ['inboxUrl' => $this->inboxUrl, 'channelsUrl' => $this->channelsUrl, 'expiresAt' => $this->expiresAt];
    }
}
