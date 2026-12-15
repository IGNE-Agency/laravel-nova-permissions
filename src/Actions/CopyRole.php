<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Actions;

use Igne\NovaPermissions\Exceptions\RoleChangeRefusedException;
use Igne\NovaPermissions\Roles\Contracts\RoleStore;
use Igne\NovaPermissions\Roles\StoredRole;
use Igne\NovaPermissions\Rules\RoleEditRule;
use Igne\NovaPermissions\Tree\CopyPreview;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Database\Eloquent\Model;

/**
 * Creates a role with the permissions of another, without those the editor may not grant.
 */
final readonly class CopyRole
{
    public function __construct(
        private RoleStore $roleStore,
        private RoleEditRule $roleEditRule,
        private CopyPreview $copyPreview,
        private CommitsRoleChanges $commitsRoleChanges,
    ) {}

    public function handle(Authorizable&Model $editor, StoredRole $source, string $name): StoredRole
    {
        if (! $this->roleEditRule->mayCreate($editor)) {
            throw RoleChangeRefusedException::roleLocked($this->roleEditRule->createDenialReason($editor));
        }

        return $this->commitsRoleChanges->commit(function () use ($editor, $source, $name): StoredRole {
            $copy = $this->roleStore->create($name);
            $grantable = array_values(array_diff($this->roleStore->permissionNames($source), $this->copyPreview->ungrantable($editor, $source)));
            $this->roleStore->grant($copy, $grantable);

            return $copy;
        });
    }
}
