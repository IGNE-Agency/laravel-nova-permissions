<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Permissions;

use Igne\Permissions\Contracts\SpaceEnum;

/**
 * The name of the permission to manage roles: in one space, or with the space placeholder the Gate
 * fills in with the checked user's own spaces.
 */
final readonly class ManagePermission
{
    public function name(?SpaceEnum $space = null): string
    {
        return $space === null
            ? permission()->name(RoleManagementPermission::MANAGE)
            : permission()->in($space)->name(RoleManagementPermission::MANAGE);
    }
}
