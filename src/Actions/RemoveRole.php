<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Actions;

use Igne\NovaPermissions\Roles\Contracts\RoleStore;
use Igne\NovaPermissions\Roles\StoredRole;
use Igne\NovaPermissions\Rules\RoleEditRule;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Database\Eloquent\Model;

/**
 * Takes a role away from a user, when the rule allows it.
 */
final readonly class RemoveRole
{
    public function __construct(
        private RoleStore $roleStore,
        private RoleEditRule $roleEditRule,
        private CommitsRoleChanges $commitsRoleChanges,
    ) {}

    public function handle(Authorizable&Model $editor, Authorizable&Model $user, StoredRole $role): void
    {
        if (! $this->roleEditRule->mayAssign($editor, $user, $role)) {
            throw AssignmentRefusal::for($this->roleEditRule, $editor, $user, $role);
        }

        $this->commitsRoleChanges->commit(fn () => $this->roleStore->remove($user, $role));
    }
}
