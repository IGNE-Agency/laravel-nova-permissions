<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Tests\Fixtures\Rules;

use Igne\NovaPermissions\Roles\StoredRole;
use Igne\NovaPermissions\Rules\RoleEditRule;
use Igne\NovaPermissions\Tests\Fixtures\Enums\Space;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Database\Eloquent\Model;

/**
 * A project's own rule: managers may edit every role, their own included, and may not grant the
 * manage permission.
 */
final class EditAnyRoleRule extends RoleEditRule
{
    public function mayEdit(Authorizable&Model $editor, StoredRole $role): bool
    {
        return $this->managesRoles($editor);
    }

    public function mayGrant(Authorizable&Model $editor, StoredRole $role, string $permissionName): bool
    {
        return $permissionName !== $this->managePermission->name(Space::ADMIN);
    }
}
