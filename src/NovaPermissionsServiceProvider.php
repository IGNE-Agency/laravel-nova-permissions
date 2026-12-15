<?php

declare(strict_types=1);

namespace Igne\NovaPermissions;

use Igne\NovaPermissions\Permissions\PermissionServiceProvider;
use Igne\NovaPermissions\Roles\RoleStoreServiceProvider;
use Igne\NovaPermissions\Rules\RuleServiceProvider;
use Igne\NovaPermissions\Tool\ToolServiceProvider;
use Illuminate\Support\ServiceProvider;

/**
 * Builds the package from its providers: one for the package itself and one
 * per feature. The app's own bindings and Nova setup win: its providers
 * register and boot after these.
 */
final class NovaPermissionsServiceProvider extends ServiceProvider
{
    /**
     * In this order: the package's config is merged before the features read it.
     *
     * @var list<class-string<ServiceProvider>>
     */
    private const array PROVIDERS = [
        PackageServiceProvider::class,
        PermissionServiceProvider::class,
        RoleStoreServiceProvider::class,
        RuleServiceProvider::class,
        ToolServiceProvider::class,
    ];

    public function register(): void
    {
        foreach (self::PROVIDERS as $provider) {
            $this->app->register($provider);
        }
    }
}
