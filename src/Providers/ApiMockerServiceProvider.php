<?php

declare(strict_types=1);

namespace ApiMocker\Providers;

use ApiMocker\Support\ApiMocker;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;

class ApiMockerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/apimocker.php', 'apimocker');

        $this->app->singleton(ApiMocker::class);
    }

    public function boot(Dispatcher $events): void
    {
        $this->registerPublishing();
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'apimocker');
        $this->registerRoutes();
        $this->configureInertia();

        $events->listen('inertia.start', function (): void {
            Inertia::share([
                'apimocker' => [
                    'menu' => config('apimocker.menu'),
                ],
            ]);
        });
    }

    protected function registerPublishing(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../../config/apimocker.php' => $this->app->configPath('apimocker.php'),
            ], 'apimocker-config');

            $this->publishes([
                __DIR__.'/../../public' => $this->app->publicPath('vendor/apimocker'),
            ], 'apimocker-assets');
        }
    }

    protected function registerRoutes(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        Route::middleware(config('apimocker.middleware', ['web', 'auth']))
            ->prefix(config('apimocker.path', 'api-mocker'))
            ->group(__DIR__.'/../../routes/web.php');
    }

    protected function configureInertia(): void
    {
        Inertia::setRootView('apimocker::app');

        View::composer('apimocker::app', function ($view): void {
            $view->with('apimockerVersion', ApiMocker::VERSION);
        });

        Blade::directive('apimockerScripts', function () {
            return '<script src="'.asset('vendor/apimocker/app.js').'"></script>';
        });
    }
}
