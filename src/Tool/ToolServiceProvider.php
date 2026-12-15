<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Tool;

use Igne\NovaPermissions\Tool\Http\Middleware\Authorize;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Laravel\Nova\Nova;

/**
 * The tool's page and API routes. Nova's tool routes do not run the viewNova gate by themselves,
 * so both route groups add Nova's API middleware, and the tool's Authorize middleware checks the
 * manage permission.
 */
final class ToolServiceProvider extends ServiceProvider
{
    private const array MIDDLEWARE = ['nova', 'nova.auth', 'nova:api', Authorize::class];

    public function boot(): void
    {
        $this->app->booted($this->routes(...));
    }

    private function routes(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        Nova::router(self::MIDDLEWARE, 'nova-permissions')
            ->group($this->path('routes/inertia.php'));

        Route::middleware(self::MIDDLEWARE)
            ->prefix('nova-vendor/nova-permissions')
            ->group($this->path('routes/api.php'));
    }

    private function path(string $path): string
    {
        return \dirname(__DIR__, 2).'/'.$path;
    }
}
