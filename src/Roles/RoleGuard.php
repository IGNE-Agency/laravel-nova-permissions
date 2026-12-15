<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Roles;

use Igne\NovaPermissions\Exceptions\NovaPermissionsException;
use Illuminate\Contracts\Config\Repository as Config;

/**
 * The auth guard whose roles the package manages: nova-permissions.guard, or else the app's
 * default guard.
 */
final readonly class RoleGuard
{
    public function __construct(private Config $config) {}

    public function name(): string
    {
        $guard = $this->config->get('nova-permissions.guard') ?? $this->config->get('auth.defaults.guard');

        return \is_string($guard) && $guard !== ''
            ? $guard
            : throw NovaPermissionsException::invalidConfig('nova-permissions.guard', 'must name an auth guard, or be null to use auth.defaults.guard');
    }
}
