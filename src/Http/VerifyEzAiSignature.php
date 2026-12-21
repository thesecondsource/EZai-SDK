<?php

namespace EzAi\Laravel\Http;

use Closure;
use Illuminate\Http\Request;

/**
 * Admits a tool request only when it is signed with the workspace's signing secret and recent:
 * X-EZAI-Signature = "v1=" . hash_hmac('sha256', "<X-EZAI-Timestamp>.<raw body>", secret).
 */
class VerifyEzAiSignature
{
    public function __construct(private array $config)
    {
    }

    public static function valid(string $secret, string $timestamp, string $body, string $signature, int $tolerance, ?int $now = null): bool
    {
        if ($secret === '' || $signature === '' || ! ctype_digit($timestamp)) {
            return false;
        }
        if (abs(($now ?? time()) - (int) $timestamp) > $tolerance) {
            return false;
        }
        $expected = 'v1='.hash_hmac('sha256', $timestamp.'.'.$body, $secret);

        return hash_equals($expected, $signature);
    }

    public function handle(Request $request, Closure $next)
    {
        $ok = self::valid(
            (string) ($this->config['signing_secret'] ?? ''),
            (string) $request->header('X-EZAI-Timestamp', ''),
            $request->getContent(),
            (string) $request->header('X-EZAI-Signature', ''),
            (int) ($this->config['signature_tolerance'] ?? 300),
        );
        if (! $ok) {
            return response()->json(['error' => 'Invalid or expired signature.'], 401);
        }

        return $next($request);
    }
}
