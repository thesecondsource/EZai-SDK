<?php

namespace EzAi\Laravel;

/**
 * A started support chat: hand it to the <x-ezai-chat> component (or use widgetScriptUrl()/token yourself).
 */
class Session
{
    public function __construct(
        public readonly string $token,
        public readonly string $threadId,
        public readonly string $expiresAt,
        public readonly string $profile,
        public readonly bool $profileReady,
        private readonly string $widgetOrigin,
    ) {
    }

    public static function fromArray(array $a, array $config): self
    {
        return new self(
            (string) ($a['sessionToken'] ?? ''),
            (string) ($a['threadId'] ?? ''),
            (string) ($a['expiresAt'] ?? ''),
            (string) ($a['profile'] ?? ''),
            (bool) ($a['profileReady'] ?? false),
            self::originOf((string) ($config['base_url'] ?? '')),
        );
    }

    /** The workspace's origin (scheme + host + port) taken from the SDK base URL: the chat widget is served from there. */
    public static function originOf(string $baseUrl): string
    {
        $p = parse_url($baseUrl);
        if (! $p || empty($p['scheme']) || empty($p['host'])) {
            return '';
        }

        return $p['scheme'].'://'.$p['host'].(isset($p['port']) ? ':'.$p['port'] : '');
    }

    public function widgetScriptUrl(): string
    {
        return $this->widgetOrigin.'/widget.js';
    }
}
