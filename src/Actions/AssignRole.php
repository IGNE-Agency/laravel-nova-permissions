<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Actions;

use Igne\NovaPermissions\Exceptions\RoleChangeRefusedException;
use Igne\NovaPermissions\Roles\Contracts\RoleStore;
use Igne\NovaPermissions\Roles\StoredRole;
use Igne\NovaPermissions\Rules\RoleEditRule;
use Igne\Permissions\AccessGuard;
use Igne\Permissions\Exceptions\ConflictingAccessException;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Database\Eloquent\Model;

/**
 * Gives a user a role, when the rule allows it and the access guard finds no conflict.
 */
final readonly class AssignRole
{
    public function __construct(
        private RoleStore $roleStore,
        private RoleEditRule $roleEditRule,
        private AccessGuard $accessGuard,
        private CommitsRoleChanges $commitsRoleChanges,
    ) {}

    public function handle(Authorizable&Model $editor, Authorizable&Model $user, StoredRole $role): void
    {
        if (! $this->roleEditRule->mayAssign($editor, $user, $role)) {
            throw AssignmentRefusal::for($this->roleEditRule, $editor, $user, $role);
        }

        try {
            $this->accessGuard->assertCanAssignRoles($user, [$role->name]);
        } catch (ConflictingAccessException) {
            throw RoleChangeRefusedException::exclusiveSpaceConflict();
        }

        $this->commitsRoleChanges->commit(fn () => $this->roleStore->assign($user, $role));
    }
}
