<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Assignments;

use Igne\NovaPermissions\Guards\ExclusiveSpaceCheck;
use Igne\NovaPermissions\Roles\Contracts\RoleStore;
use Igne\NovaPermissions\Roles\StoredRole;
use Igne\NovaPermissions\Rules\RoleEditRule;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Database\Eloquent\Model;

/**
 * Whether an editor may apply a role selection to a user: the rule allows every role it adds or
 * takes away, and the roles the user holds afterwards stay within one exclusive space.
 */
final readonly class RoleSelectionCheck
{
    public function __construct(
        private RoleStore $roleStore,
        private RoleEditRule $roleEditRule,
        private ExclusiveSpaceCheck $exclusiveSpaceCheck,
    ) {}

    public function mayApply(Authorizable&Model $editor, RoleSelection $selection): bool
    {
        return $this->deniedRole($editor, $selection) === null
            && ! $this->spansExclusiveSpaces($selection);
    }

    public function denialReason(Authorizable&Model $editor, RoleSelection $selection): string
    {
        $deniedRole = $this->deniedRole($editor, $selection);

        return match (true) {
            $deniedRole !== null => $this->roleEditRule->assignDenialReason($editor, $selection->user, $deniedRole),
            $this->spansExclusiveSpaces($selection) => __('nova-permissions::refusals.exclusive_space_conflict'),
            default => __('nova-permissions::fields.roles.denied'),
        };
    }

    /**
     * The first role the selection changes that the rule does not let the editor assign.
     */
    private function deniedRole(Authorizable&Model $editor, RoleSelection $selection): ?StoredRole
    {
        return collect($selection->changed())
            ->first(fn (StoredRole $role): bool => ! $this->roleEditRule->mayAssign($editor, $selection->user, $role));
    }

    /**
     * Whether the user's permissions after the selection, from their roles and their direct
     * permissions, reach into two exclusive spaces.
     */
    private function spansExclusiveSpaces(RoleSelection $selection): bool
    {
        $directNames = $selection->user->exists ? $this->roleStore->directPermissionNames($selection->user) : [];

        return $this->exclusiveSpaceCheck->roleSpansExclusiveSpaces(array_values(array_unique([
            ...$directNames,
            ...collect($selection->resulting)->flatMap(fn (StoredRole $role): array => $this->roleStore->permissionNames($role))->all(),
        ])));
    }
}
