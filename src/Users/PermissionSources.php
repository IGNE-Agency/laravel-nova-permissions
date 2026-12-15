<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Users;

/**
 * Where a user's permissions come from: the roles that grant each name, the names granted to the
 * user directly, and the names their granted names imply.
 */
final readonly class PermissionSources
{
    /**
     * @param  array<string, list<string>>  $roleNamesByPermission  per name granted through a role, the names of the roles that grant it
     * @param  list<string>  $directNames
     * @param  array<string, list<string>>  $impliedBy  per implied name that is not granted itself, the granted names that imply it
     */
    public function __construct(
        public array $roleNamesByPermission,
        public array $directNames,
        public array $impliedBy,
    ) {}

    /**
     * The names granted through a role or directly.
     *
     * @return list<string>
     */
    public function grantedNames(): array
    {
        return array_values(array_unique([...array_map(strval(...), array_keys($this->roleNamesByPermission)), ...$this->directNames]));
    }

    /**
     * The names the user holds: granted or implied.
     *
     * @return list<string>
     */
    public function effectiveNames(): array
    {
        return [...$this->grantedNames(), ...array_map(strval(...), array_keys($this->impliedBy))];
    }

    /**
     * @return list<string>
     */
    public function rolesGranting(string $permissionName): array
    {
        return $this->roleNamesByPermission[$permissionName] ?? [];
    }

    public function isDirect(string $permissionName): bool
    {
        return \in_array($permissionName, $this->directNames, true);
    }

    public function isImplied(string $permissionName): bool
    {
        return \array_key_exists($permissionName, $this->impliedBy);
    }
}
