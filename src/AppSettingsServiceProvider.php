<?php

namespace DevB\FilamentAppSettings;

use Illuminate\Support\ServiceProvider;

class AppSettingsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/filament-app-settings.php',
            'filament-app-settings'
        );
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'filament-app-settings');

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $this->publishes([
            __DIR__.'/../config/filament-app-settings.php' => config_path('filament-app-settings.php'),
        ], 'filament-app-settings-config');

        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/filament-app-settings'),
        ], 'filament-app-settings-views');
    }
}
