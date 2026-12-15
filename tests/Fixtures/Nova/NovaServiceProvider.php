<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Tests\Fixtures\Nova;

use Igne\NovaPermissions\Tool\PermissionsTool;
use Illuminate\Support\Facades\Gate;
use Laravel\Nova\Dashboards\Main;
use Laravel\Nova\Nova;
use Laravel\Nova\NovaApplicationServiceProvider;

/**
 * The Nova setup of an app that runs the package: Nova's own login routes,
 * the main dashboard, the user resource with the roles field and the role
 * management tool. Every user may open Nova.
 */
final class NovaServiceProvider extends NovaApplicationServiceProvider
{
    protected function routes(): void
    {
        Nova::routes()
            ->withAuthenticationRoutes()
            ->withPasswordResetRoutes()
            ->withoutEmailVerificationRoutes()
            ->register();
    }

    protected function gate(): void
    {
        Gate::define('viewNova', static fn (): bool => true);
    }

    /**
     * @return list<Main>
     */
    protected function dashboards(): array
    {
        return [new Main];
    }

    protected function resources(): void
    {
        Nova::resources([UserResource::class]);
    }

    /**
     * @return list<PermissionsTool>
     */
    public function tools(): array
    {
        return [new PermissionsTool];
    }
}
