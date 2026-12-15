<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Roles;

use Igne\NovaPermissions\Exceptions\NovaPermissionsException;
use Igne\NovaPermissions\Roles\Contracts\RoleStore;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\PermissionServiceProvider as SpatiePermissionServiceProvider;

/**
 * Binds the role store: spatie's when spatie/laravel-permission is registered. A store the app
 * binds itself wins; without spatie and without one, resolving the store says what to bind.
 */
final class RoleStoreServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Every provider registers before any boots, so this sees spatie's provider wherever it
        // sits in the list, and a store the app bound in its own register(). Naming spatie's class
        // loads nothing, so the check is safe without spatie installed.
        if ($this->app->getProviders(SpatiePermissionServiceProvider::class) !== []) {
            $this->app->bindIf(RoleStore::class, SpatieRoleStore::class);

            return;
        }

        $this->app->bindIf(RoleStore::class, static fn (): never => throw NovaPermissionsException::missingRoleStore());
    }
}
