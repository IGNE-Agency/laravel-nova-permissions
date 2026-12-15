<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Permissions;

use Igne\Permissions\Concerns\ResolvesPermissions;
use Igne\Permissions\Contracts\FiltersPerSpace;
use Igne\Permissions\Contracts\HasLabel;
use Igne\Permissions\Contracts\PermissionEnum;
use Igne\Permissions\Contracts\SpaceEnum;
use Igne\Permissions\Contracts\UsesSpaces;
use Illuminate\Support\Facades\Config;

/**
 * The permission to manage roles: open the role management tool, and create and edit roles under
 * the role edit rule. It exists in the spaces of nova-permissions.spaces, or in every space.
 */
enum RoleManagementPermission: string implements FiltersPerSpace, HasLabel, PermissionEnum, UsesSpaces
{
    use ResolvesPermissions;

    case MANAGE = 'manageRoles';

    public static function allowedForSpace(SpaceEnum $space): bool
    {
        $spaces = Config::get('nova-permissions.spaces');

        return ! \is_array($spaces) || \in_array($space, $spaces, true);
    }

    public function label(): string
    {
        return __('nova-permissions::permissions.manage_roles.label');
    }

    public function description(): string
    {
        return __('nova-permissions::permissions.manage_roles.description');
    }
}
