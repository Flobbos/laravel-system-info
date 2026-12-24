<?php

namespace Flobbos\LaravelSystemInfo;

use Flobbos\LaravelSystemInfo\Commands\CheckOutdatedCommand;
use Flobbos\LaravelSystemInfo\Commands\InstallCommand;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class LaravelSystemInfoServiceProvider extends ServiceProvider
{
    public function boot()
    {
        $this->publishes([
            __DIR__.'/config/laravel-system-info.php' => config_path('laravel-system-info.php'),
        ], 'laravel-system-info-config');

        $this->registerRoutes();

        $this->commands([
            InstallCommand::class,
            CheckOutdatedCommand::class,
        ]);

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            if ($time = config('laravel-system-info.check_at')) {
                $schedule->command(CheckOutdatedCommand::class)->dailyAt($time)->runInBackground();
            }
        });
    }

    public function register()
    {
        $this->mergeConfigFrom(__DIR__.'/config/laravel-system-info.php', 'laravel-system-info');
        $this->app->register(MiddlewareServiceProvider::class);
    }

    protected function registerRoutes()
    {
        Route::group([
            'middleware' => 'laravel-system-info.token',
        ], function () {
            Route::get('/api/system-info', [SystemInfoController::class, 'index']);
        });
    }
}
