<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Tool;

use Igne\NovaPermissions\Tool\Http\Middleware\Authorize;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Laravel\Nova\Nova;

/**
 * The tool's page and API routes, and its assets and Vue texts. Nova's tool routes do not run the viewNova gate by themselves,
 * so both route groups add Nova's API middleware, and the tool's Authorize middleware checks the
 * manage permission.
 */
final class ToolServiceProvider extends ServiceProvider
{
    private const array MIDDLEWARE = ['nova', 'nova.auth', 'nova:api', Authorize::class];

    public function boot(): void
    {
        $this->app->booted($this->routes(...));

        Nova::serving(function (): void {
            $this->assets();
            $this->translations();
        });
    }

    /**
     * The tool's script and stylesheet, on every Nova page, as the fields need them on resources.
     * Nova serves an asset under a fixed name, so the name carries a hash of the build: a new
     * build gets a new URL instead of a cached old one.
     */
    private function assets(): void
    {
        $script = $this->path('dist/js/nova-permissions.js');
        $style = $this->path('dist/css/nova-permissions.css');

        Nova::script('nova-permissions-'.md5_file($script), $script);
        Nova::style('nova-permissions-'.md5_file($style), $style);
    }

    /**
     * The Vue texts in the user's language, then the app's own for the same keys, which win.
     */
    private function translations(): void
    {
        $locale = $this->app->getLocale();

        Nova::translations($this->path("lang/vue/{$locale}.json"));
        Nova::translations($this->app->langPath("vendor/nova-permissions/{$locale}.json"));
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
