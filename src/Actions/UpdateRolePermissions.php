<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Actions;

use Igne\NovaPermissions\Exceptions\RoleChangeRefusedException;
use Igne\NovaPermissions\Guards\ExclusiveSpaceCheck;
use Igne\NovaPermissions\Roles\Contracts\RoleStore;
use Igne\NovaPermissions\Roles\StoredRole;
use Igne\NovaPermissions\Rules\RoleEditRule;
use Igne\Permissions\PermissionRegistry;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Database\Eloquent\Model;

/**
 * Grants and revokes permissions on a role, as a diff: every name must exist, the editor must be
 * allowed to edit the role and to grant each new name, and no space conflict may follow, neither
 * within the role nor for one of its users.
 */
final readonly class UpdateRolePermissions
{
    public function __construct(
        private RoleStore $roleStore,
        private RoleEditRule $roleEditRule,
        private PermissionRegistry $registry,
        private ExclusiveSpaceCheck $exclusiveSpaceCheck,
        private CommitsRoleChanges $commitsRoleChanges,
    ) {}

    public function handle(Authorizable&Model $editor, StoredRole $role, PermissionChange $change): void
    {
        $this->assertKnown([...$change->grant, ...$change->revoke]);
        $this->assertEditable($editor, $role);
        $this->assertGrantable($editor, $role, $change->grant);

        $this->commitsRoleChanges->commit(function () use ($role, $change): void {
            $this->assertNoConflict($role, $change);

            $this->roleStore->revoke($role, $change->revoke);
            $this->roleStore->grant($role, $change->grant);
        });
    }

    /**
     * @param  list<string>  $permissionNames
     */
    private function assertKnown(array $permissionNames): void
    {
        $unknown = array_values(array_diff($permissionNames, $this->registry->allNames()));

        if ($unknown !== []) {
            throw RoleChangeRefusedException::unknownPermission($unknown);
        }
    }

    private function assertEditable(Authorizable&Model $editor, StoredRole $role): void
    {
        if (! $this->roleEditRule->mayEdit($editor, $role)) {
            throw RoleChangeRefusedException::roleLocked($this->roleEditRule->editDenialReason($editor, $role));
        }
    }

    /**
     * @param  list<string>  $permissionNames
     */
    private function assertGrantable(Authorizable&Model $editor, StoredRole $role, array $permissionNames): void
    {
        foreach ($permissionNames as $name) {
            if (! $this->roleEditRule->mayGrant($editor, $role, $name)) {
                throw RoleChangeRefusedException::permissionNotGrantable($this->roleEditRule->grantDenialReason($editor, $role, $name));
            }
        }
    }

    private function assertNoConflict(StoredRole $role, PermissionChange $change): void
    {
        if ($change->grant === []) {
            return;
        }

        if ($this->exclusiveSpaceCheck->roleSpansExclusiveSpaces($change->applyTo($this->roleStore->permissionNames($role)))
            || $this->exclusiveSpaceCheck->conflictingHolders($role, $change->grant) > 0) {
            throw RoleChangeRefusedException::exclusiveSpaceConflict();
        }
    }
}
