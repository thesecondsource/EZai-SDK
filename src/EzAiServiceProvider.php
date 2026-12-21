<?php

namespace EzAi\Laravel;

use EzAi\Laravel\Commands\ProfileCommand;
use EzAi\Laravel\Commands\SyncCommand;
use EzAi\Laravel\Http\EventController;
use EzAi\Laravel\Http\ToolController;
use EzAi\Laravel\Http\UsageController;
use EzAi\Laravel\Http\VerifyEzAiSignature;
use EzAi\Laravel\Partner\PartnerClient;
use EzAi\Laravel\Tools\ToolRegistry;
use EzAi\Laravel\View\ChannelsComponent;
use EzAi\Laravel\View\ChatComponent;
use EzAi\Laravel\View\InboxComponent;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class EzAiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/ezai.php', 'ezai');

        $this->app->singleton(Client::class, fn ($app) => new Client($app->make(Http::class), $app['config']['ezai']));
        $this->app->singleton(PartnerClient::class, fn ($app) => new PartnerClient($app->make(Http::class), $app['config']['ezai']));
        $this->app->singleton(ToolRegistry::class, fn ($app) => new ToolRegistry($app, (array) $app['config']['ezai.tools']));
        $this->app->singleton(EzAiManager::class, fn ($app) => new EzAiManager($app->make(Client::class), $app->make(ToolRegistry::class), $app['config']['ezai'], $app->make(PartnerClient::class)));
        $this->app->bind(VerifyEzAiSignature::class, fn ($app) => new VerifyEzAiSignature($app['config']['ezai']));
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'ezai');
        Blade::component('ezai-chat', ChatComponent::class);
        Blade::component('ezai-inbox', InboxComponent::class);
        Blade::component('ezai-channels', ChannelsComponent::class);

        // Route::ezaiTools() in routes/web.php or routes/api.php. No session, cookies or CSRF: the request is signed instead.
        Route::macro('ezaiTools', function (?string $path = null) {
            return Route::post($path ?? config('ezai.tools_path', '/ezai/tools'), ToolController::class)
                ->middleware(VerifyEzAiSignature::class)
                ->withoutMiddleware([
                    // Laravel 13: PreventRequestForgery; 11-12: ValidateCsrfToken; 10: VerifyCsrfToken (and the app's subclass of it).
                    'Illuminate\Foundation\Http\Middleware\PreventRequestForgery',
                    \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
                    \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
                ])
                ->name('ezai.tools');
        });

        // Route::ezaiUsage(): EZ AI's check before each answer (POST /ezai/usage, the tools path with /usage). Answers with the
        // callback set by EzAi::checkUsageUsing(). Signed like the tools route, no CSRF.
        Route::macro('ezaiUsage', function (?string $path = null) {
            return Route::post($path ?? app(EzAiManager::class)->usagePath(), UsageController::class)
                ->middleware(VerifyEzAiSignature::class)
                ->withoutMiddleware([
                    'Illuminate\Foundation\Http\Middleware\PreventRequestForgery',
                    \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
                    \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
                ])
                ->name('ezai.usage');
        });

        // Route::ezaiEvents(): shop events from the chat (commerce: POST /ezai/events, the tools path with /events). Answers with the
        // handler set by EzAi::handleEventsUsing(). Signed like the tools route, no CSRF.
        Route::macro('ezaiEvents', function (?string $path = null) {
            return Route::post($path ?? app(EzAiManager::class)->eventsPath(), EventController::class)
                ->middleware(VerifyEzAiSignature::class)
                ->withoutMiddleware([
                    'Illuminate\Foundation\Http\Middleware\PreventRequestForgery',
                    \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
                    \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
                ])
                ->name('ezai.events');
        });

        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/../config/ezai.php' => config_path('ezai.php')], 'ezai-config');
            $this->commands([SyncCommand::class, ProfileCommand::class]);
        }
    }
}
