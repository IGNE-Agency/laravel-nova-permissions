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
 * Gives a role a new name.
 */
final readonly class RenameRole
{
    public function __construct(
        private RoleStore $roleStore,
        private RoleEditRule $roleEditRule,
        private CommitsRoleChanges $commitsRoleChanges,
    ) {}

    public function handle(Authorizable&Model $editor, StoredRole $role, string $name): StoredRole
    {
        if (! $this->roleEditRule->mayRename($editor, $role)) {
            throw RoleChangeRefusedException::roleLocked($this->roleEditRule->renameDenialReason($editor, $role));
        }

        return $this->commitsRoleChanges->commit(fn (): StoredRole => $this->roleStore->rename($role, $name));
    }
}
