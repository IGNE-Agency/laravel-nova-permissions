<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Tree;

use Igne\NovaPermissions\Roles\Contracts\RoleStore;
use Igne\NovaPermissions\Roles\StoredRole;
use Igne\NovaPermissions\Rules\RoleEditRule;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Database\Eloquent\Model;

/**
 * The permissions of a role the editor may not grant, so a copy of it leaves them out.
 */
final readonly class CopyPreview
{
    public function __construct(
        private RoleStore $roleStore,
        private RoleEditRule $roleEditRule,
    ) {}

    /**
     * @return list<string>
     */
    public function ungrantable(Authorizable&Model $editor, StoredRole $role): array
    {
        return array_values(array_filter(
            $this->roleStore->permissionNames($role),
            fn (string $name): bool => ! $this->roleEditRule->mayGrant($editor, $role, $name),
        ));
    }
}
