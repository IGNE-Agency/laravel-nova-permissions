<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Rules;

use Igne\NovaPermissions\Permissions\ManagePermission;
use Igne\NovaPermissions\Roles\AppRoles;
use Igne\NovaPermissions\Roles\Contracts\RoleStore;
use Igne\NovaPermissions\Roles\StoredRole;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Database\Eloquent\Model;

/**
 * Decides who may create, edit, grant, assign, rename and delete roles. Every may* method answers
 * one question with a bool; its *DenialReason method explains a denial to the user.
 *
 * The package calls this class directly, never through the Gate, so a Gate::before callback that
 * lets a super admin through everything does not skip it. Extend it and bind the subclass to code
 * the project's own rules; the reasons call the may* methods, so an override shows up in them.
 *
 * The defaults stop anyone from editing a role they hold and from changing their own roles: a
 * copy of your own role is a role you do not hold, but you can never assign it to yourself.
 */
class RoleEditRule
{
    public function __construct(
        protected readonly RoleStore $roleStore,
        protected readonly AppRoles $appRoles,
        protected readonly ManagePermission $managePermission,
    ) {}

    /**
     * Whether the editor may create a role, or copy one.
     */
    public function mayCreate(Authorizable&Model $editor): bool
    {
        return $this->managesRoles($editor);
    }

    /**
     * Whether the editor may change which permissions the role has: only a role they do not hold.
     */
    public function mayEdit(Authorizable&Model $editor, StoredRole $role): bool
    {
        return $this->managesRoles($editor) && ! $this->holds($editor, $role);
    }

    /**
     * Whether the editor may grant the permission to a role they may edit. Every permission by
     * default.
     */
    public function mayGrant(Authorizable&Model $editor, StoredRole $role, string $permissionName): bool
    {
        return true;
    }

    /**
     * Whether the editor may give the user the role or take it away: never their own roles, and
     * only roles they may edit.
     */
    public function mayAssign(Authorizable&Model $editor, Authorizable&Model $user, StoredRole $role): bool
    {
        return $this->managesRoles($editor)
            && ! $editor->is($user)
            && $this->mayEdit($editor, $role);
    }

    /**
     * Whether the editor may rename the role: a custom role they may edit.
     */
    public function mayRename(Authorizable&Model $editor, StoredRole $role): bool
    {
        return $this->mayEdit($editor, $role) && ! $this->appRoles->isAppRole($role);
    }

    /**
     * Whether the editor may delete the role: a custom role they may edit.
     */
    public function mayDelete(Authorizable&Model $editor, StoredRole $role): bool
    {
        return $this->mayEdit($editor, $role) && ! $this->appRoles->isAppRole($role);
    }

    public function createDenialReason(Authorizable&Model $editor): string
    {
        return $this->managesRoles($editor)
            ? __('nova-permissions::rules.create.denied')
            : __('nova-permissions::rules.no_permission');
    }

    public function editDenialReason(Authorizable&Model $editor, StoredRole $role): string
    {
        return match (true) {
            ! $this->managesRoles($editor) => __('nova-permissions::rules.no_permission'),
            $this->holds($editor, $role) => __('nova-permissions::rules.edit.own_role'),
            default => __('nova-permissions::rules.edit.denied'),
        };
    }

    public function grantDenialReason(Authorizable&Model $editor, StoredRole $role, string $permissionName): string
    {
        return __('nova-permissions::rules.grant.denied');
    }

    public function assignDenialReason(Authorizable&Model $editor, Authorizable&Model $user, StoredRole $role): string
    {
        return match (true) {
            ! $this->managesRoles($editor) => __('nova-permissions::rules.no_permission'),
            $editor->is($user) => __('nova-permissions::rules.assign.self'),
            ! $this->mayEdit($editor, $role) => $this->editDenialReason($editor, $role),
            default => __('nova-permissions::rules.assign.denied'),
        };
    }

    public function renameDenialReason(Authorizable&Model $editor, StoredRole $role): string
    {
        return match (true) {
            ! $this->mayEdit($editor, $role) => $this->editDenialReason($editor, $role),
            $this->appRoles->isAppRole($role) => __('nova-permissions::rules.rename.app_role'),
            default => __('nova-permissions::rules.rename.denied'),
        };
    }

    public function deleteDenialReason(Authorizable&Model $editor, StoredRole $role): string
    {
        return match (true) {
            ! $this->mayEdit($editor, $role) => $this->editDenialReason($editor, $role),
            $this->appRoles->isAppRole($role) => __('nova-permissions::rules.delete.app_role'),
            default => __('nova-permissions::rules.delete.denied'),
        };
    }

    /**
     * Whether the editor holds the manage permission in one of their spaces.
     */
    protected function managesRoles(Authorizable&Model $editor): bool
    {
        return $editor->can($this->managePermission->name());
    }

    private function holds(Authorizable&Model $editor, StoredRole $role): bool
    {
        return collect($this->roleStore->rolesOf($editor))->contains(static fn (StoredRole $held): bool => $held->key === $role->key);
    }
}
