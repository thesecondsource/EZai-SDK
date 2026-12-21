<?php

namespace EzAi\Laravel\Facades;

use EzAi\Laravel\EzAiManager;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \EzAi\Laravel\SessionBuilder session()
 * @method static array profile(string $key, string $name)
 * @method static array sync(?string $endpoint = null)
 * @method static string toolsEndpoint()
 * @method static void resolveAccountUsing(\Closure $enter, ?\Closure $leave = null)
 * @method static array usage()
 * @method static void checkUsageUsing(\Closure $check)
 * @method static string usagePath()
 * @method static void handleEventsUsing(\Closure $handler)
 * @method static string eventsPath()
 * @method static array note(string $threadId, string $kind, string $text)
 * @method static \EzAi\Laravel\Client client()
 * @method static \EzAi\Laravel\Partner\PartnerClient partner()
 */
class EzAi extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return EzAiManager::class;
    }
}
