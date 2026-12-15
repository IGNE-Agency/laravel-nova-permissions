<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Tool\Views;

use Igne\NovaPermissions\Roles\AppRoles;
use Igne\NovaPermissions\Roles\Contracts\RoleStore;
use Igne\NovaPermissions\Roles\StoredRole;
use Igne\NovaPermissions\Rules\RoleEditRule;
use Igne\NovaPermissions\Tree\ImpliedPermissions;
use Igne\NovaPermissions\Tree\PermissionTree;
use Igne\NovaPermissions\Tree\RoleSummary;
use Igne\NovaPermissions\Users\UserDirectory;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Database\Eloquent\Model;

/**
 * Builds what the tool shows of a role for one editor: the rule's answers with their reasons, and
 * what the role store and the permission tree say about it.
 */
final readonly class RoleViews
{
    public function __construct(
        private RoleStore $roleStore,
        private RoleEditRule $roleEditRule,
        private AppRoles $appRoles,
        private RoleSummary $roleSummary,
        private ImpliedPermissions $impliedPermissions,
        private PermissionTree $permissionTree,
        private UserDirectory $userDirectory,
    ) {}

    public function overview(Authorizable&Model $editor, StoredRole $role): RoleOverview
    {
        $mayEdit = $this->roleEditRule->mayEdit($editor, $role);

        return new RoleOverview(
            $role,
            $this->appRoles->isAppRole($role),
            $this->roleSummary->summarize($this->roleStore->permissionNames($role)),
            $mayEdit,
            $mayEdit ? null : $this->roleEditRule->editDenialReason($editor, $role),
        );
    }

    public function detail(Authorizable&Model $editor, StoredRole $role): RoleDetail
    {
        $permissionNames = $this->roleStore->permissionNames($role);
        $mayEdit = $this->roleEditRule->mayEdit($editor, $role);
        $mayRename = $this->roleEditRule->mayRename($editor, $role);
        $mayDelete = $this->roleEditRule->mayDelete($editor, $role);

        return new RoleDetail(
            $role,
            $this->appRoles->isAppRole($role),
            $permissionNames,
            $this->impliedPermissions->impliedBy($permissionNames),
            $this->roleStore->holderCount($role),
            $mayEdit,
            $mayEdit ? null : $this->roleEditRule->editDenialReason($editor, $role),
            $mayRename,
            $mayRename ? null : $this->roleEditRule->renameDenialReason($editor, $role),
            $mayDelete,
            $mayDelete ? null : $this->roleEditRule->deleteDenialReason($editor, $role),
            $mayEdit ? $this->ungrantable($editor, $role) : [],
        );
    }

    public function holder(Authorizable&Model $editor, StoredRole $role, Authorizable&Model $user): RoleHolder
    {
        $mayRemove = $this->roleEditRule->mayAssign($editor, $user, $role);

        return new RoleHolder(
            $this->userDirectory->key($user),
            $this->userDirectory->title($user),
            $mayRemove,
            $mayRemove ? null : $this->roleEditRule->assignDenialReason($editor, $user, $role),
        );
    }

    /**
     * @return array<string, string>
     */
    private function ungrantable(Authorizable&Model $editor, StoredRole $role): array
    {
        $ungrantable = [];

        foreach ($this->permissionTree->names() as $name) {
            if (! $this->roleEditRule->mayGrant($editor, $role, $name)) {
                $ungrantable[$name] = $this->roleEditRule->grantDenialReason($editor, $role, $name);
            }
        }

        return $ungrantable;
    }
}
