<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Actions;

use Igne\NovaPermissions\Exceptions\RoleChangeRefusedException;
use Igne\NovaPermissions\Roles\StoredRole;
use Igne\NovaPermissions\Rules\RoleEditRule;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Database\Eloquent\Model;

/**
 * The refusal for a role assignment the rule denied: a change to the editor's own roles, or a role
 * they may not assign.
 */
final class AssignmentRefusal
{
    public static function for(RoleEditRule $roleEditRule, Authorizable&Model $editor, Authorizable&Model $user, StoredRole $role): RoleChangeRefusedException
    {
        $reason = $roleEditRule->assignDenialReason($editor, $user, $role);

        return $editor->is($user)
            ? RoleChangeRefusedException::selfAssignment($reason)
            : RoleChangeRefusedException::roleLocked($reason);
    }
}
