<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Users;

use Igne\NovaPermissions\Roles\Contracts\RoleStore;
use Igne\NovaPermissions\Tree\ImpliedPermissions;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Database\Eloquent\Model;

/**
 * Looks up where a user's permissions come from, with a fixed number of queries however many
 * roles they hold.
 */
final readonly class PermissionSourceLookup
{
    public function __construct(
        private RoleStore $roleStore,
        private ImpliedPermissions $impliedPermissions,
    ) {}

    public function of(Authorizable&Model $user): PermissionSources
    {
        $roleNamesByPermission = [];

        foreach ($this->roleStore->rolePermissionNames($user) as $roleName => $permissionNames) {
            foreach ($permissionNames as $permissionName) {
                $roleNamesByPermission[$permissionName][] = (string) $roleName;
            }
        }

        $directNames = $this->roleStore->directPermissionNames($user);
        $grantedNames = (new PermissionSources($roleNamesByPermission, $directNames, []))->grantedNames();

        return new PermissionSources($roleNamesByPermission, $directNames, $this->impliedPermissions->impliedBy($grantedNames));
    }
}
