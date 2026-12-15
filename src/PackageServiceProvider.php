<?php

declare(strict_types=1);

namespace Igne\NovaPermissions;

use Illuminate\Support\ServiceProvider;

/**
 * The package's own config and translations, and their publishing.
 */
final class PackageServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom($this->path('config/nova-permissions.php'), 'nova-permissions');
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom($this->path('lang'), 'nova-permissions');

        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            $this->path('config/nova-permissions.php') => config_path('nova-permissions.php'),
        ], 'nova-permissions-config');

        $this->publishes([
            $this->path('lang') => $this->app->langPath('vendor/nova-permissions'),
        ], 'nova-permissions-lang');
    }

    private function path(string $path): string
    {
        return \dirname(__DIR__).'/'.$path;
    }
}
