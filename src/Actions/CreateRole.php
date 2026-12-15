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
 * Creates an empty role.
 */
final readonly class CreateRole
{
    public function __construct(
        private RoleStore $roleStore,
        private RoleEditRule $roleEditRule,
        private CommitsRoleChanges $commitsRoleChanges,
    ) {}

    public function handle(Authorizable&Model $editor, string $name): StoredRole
    {
        if (! $this->roleEditRule->mayCreate($editor)) {
            throw RoleChangeRefusedException::roleLocked($this->roleEditRule->createDenialReason($editor));
        }

        return $this->commitsRoleChanges->commit(fn (): StoredRole => $this->roleStore->create($name));
    }
}
