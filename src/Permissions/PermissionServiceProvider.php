<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Permissions;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Foundation\CachesConfiguration;
use Illuminate\Support\ServiceProvider;

/**
 * Lists the package's own permission next to the app's subjects, so permissions()->all() and the
 * app's seeder include it.
 */
final class PermissionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // A cached config already holds the subject, as mergeConfigFrom() does.
        if ($this->app instanceof CachesConfiguration && $this->app->configurationIsCached()) {
            return;
        }

        $config = $this->app->make(Config::class);
        $subjects = $config->get('permissions.subjects', []);
        $subjects = \is_array($subjects) ? $subjects : [];

        if (! \in_array(RoleManagementPermission::class, $subjects, true)) {
            $config->set('permissions.subjects', [...$subjects, RoleManagementPermission::class]);
        }
    }
}
