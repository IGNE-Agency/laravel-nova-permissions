<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Actions;

use Igne\NovaPermissions\Exceptions\RoleChangeRefusedException;
use Igne\NovaPermissions\Roles\Contracts\RoleStore;
use Igne\NovaPermissions\Roles\StoredRole;
use Igne\NovaPermissions\Rules\RoleEditRule;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Database\Eloquent\Model;

/**
 * Deletes a role nobody holds any more. A role that users still hold is never deleted, so nobody
 * silently loses access.
 */
final readonly class DeleteRole
{
    public function __construct(
        private RoleStore $roleStore,
        private RoleEditRule $roleEditRule,
        private CommitsRoleChanges $commitsRoleChanges,
    ) {}

    public function handle(Authorizable&Model $editor, StoredRole $role): void
    {
        if (! $this->roleEditRule->mayDelete($editor, $role)) {
            throw RoleChangeRefusedException::roleLocked($this->roleEditRule->deleteDenialReason($editor, $role));
        }

        $this->commitsRoleChanges->commit(function () use ($role): void {
            $holderCount = $this->roleStore->holderCount($role);

            if ($holderCount > 0) {
                throw RoleChangeRefusedException::roleHasHolders($holderCount);
            }

            $this->roleStore->delete($role);
        });
    }
}
