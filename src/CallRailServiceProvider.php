<?php

namespace HardikSolanki\CallRail;

use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class CallRailServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/callrail.php', 'callrail');

        $this->app->singleton(CallRail::class, fn ($app) => new CallRail($app->make(Factory::class), $app['config']['callrail']));
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'callrail');

        if (config('callrail.page.enabled')) {
            Route::prefix(config('callrail.page.prefix', 'callrail'))
                ->middleware(config('callrail.page.middleware', ['web', 'auth']))
                ->group(__DIR__.'/../routes/web.php');
        }

        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/../config/callrail.php' => config_path('callrail.php')], 'callrail-config');
            $this->publishes([__DIR__.'/../resources/views' => resource_path('views/vendor/callrail')], 'callrail-views');
        }
    }
}
