<?php

namespace EzAi\Laravel\Tests;

use EzAi\Laravel\EzAiServiceProvider;
use EzAi\Laravel\Tests\Fixtures\SalesSummary;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

abstract class TestCase extends \Orchestra\Testbench\TestCase
{
    protected const SECRET = 'ezs_test';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    protected function getPackageProviders($app): array
    {
        return [EzAiServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
        $app['config']->set('app.url', 'https://app.test');
        $app['config']->set('ezai.base_url', 'https://shop.ezai.test/api/sdk/v1/');
        $app['config']->set('ezai.sdk_key', 'ezk_test');
        $app['config']->set('ezai.signing_secret', self::SECRET);
        $app['config']->set('ezai.partner', ['url' => 'https://ezai.test/api/partner/v1', 'key' => 'ezp_test']);
        $app['config']->set('ezai.tools', [SalesSummary::class]);
    }

    protected function defineRoutes($router): void
    {
        // In the "web" group, as in an app's routes/web.php: the macros must take CSRF off by themselves.
        Route::middleware('web')->group(function () {
            Route::ezaiTools();
            Route::ezaiUsage();
            Route::ezaiEvents();
        });
    }
}
