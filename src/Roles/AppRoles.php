<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Roles;

use BackedEnum;
use Igne\NovaPermissions\Exceptions\NovaPermissionsException;
use Illuminate\Contracts\Config\Repository as Config;

/**
 * The roles the app relies on itself, from the role enum in nova-permissions.app_roles. They can
 * never be renamed or deleted; every other role is a custom role.
 */
final readonly class AppRoles
{
    public function __construct(private Config $config) {}

    public function isAppRole(StoredRole $role): bool
    {
        return \in_array($role->name, $this->names(), true);
    }

    /**
     * @return list<string>
     */
    private function names(): array
    {
        $roleEnum = $this->config->get('nova-permissions.app_roles');

        if ($roleEnum === null) {
            return [];
        }

        if (! \is_string($roleEnum) || ! is_a($roleEnum, BackedEnum::class, true)) {
            throw NovaPermissionsException::invalidConfig('nova-permissions.app_roles', 'must be a backed enum class or null');
        }

        return array_map(static fn (BackedEnum $case): string => (string) $case->value, $roleEnum::cases());
    }
}
