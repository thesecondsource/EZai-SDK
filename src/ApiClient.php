<?php

namespace EzAi\Laravel;

use Illuminate\Http\Client\Factory as Http;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;

/** Server-to-server calls to EZ AI. Every call carries a secret key; nothing here may run in a browser. */
abstract class ApiClient
{
    public function __construct(private Http $http, protected array $config)
    {
    }

    protected function requestTo(?string $base, ?string $key, string $missing): PendingRequest
    {
        $base = rtrim((string) $base, '/');
        if ($base === '' || (string) $key === '') {
            throw new EzAiException($missing);
        }

        return $this->http->baseUrl($base)
            ->withToken((string) $key)
            ->acceptJson()
            ->asJson()
            ->timeout((int) ($this->config['timeout'] ?? 10))
            ->withUserAgent('ezai-laravel/1');
    }

    protected function check(Response $res, string $what): array
    {
        if ($res->successful()) {
            return (array) $res->json();
        }
        $msg = $res->json('error') ?: $res->body();
        throw new EzAiException("EZ AI {$what} failed (HTTP {$res->status()}): {$msg}", $res->status(), null, $res->json('code'));
    }
}
