<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Http\Requests;

use Igne\NovaPermissions\Roles\StoredRole;

/**
 * A new name for the role in the route.
 */
final class RenameRoleRequest extends RoleNameRequest
{
    protected function renamedRole(): StoredRole
    {
        return $this->role();
    }
}
