<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Actions;

use Igne\NovaPermissions\Assignments\RoleSelection;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Database\Eloquent\Model;

/**
 * Gives a user the roles chosen for them: takes the dropped roles away first, so a switch between
 * roles of two exclusive spaces passes the access guard, then adds the new ones.
 */
final readonly class ApplyRoleSelection
{
    public function __construct(
        private AssignRole $assignRole,
        private RemoveRole $removeRole,
    ) {}

    public function handle(Authorizable&Model $editor, RoleSelection $selection): void
    {
        foreach ($selection->removed as $role) {
            $this->removeRole->handle($editor, $selection->user, $role);
        }

        foreach ($selection->added as $role) {
            $this->assignRole->handle($editor, $selection->user, $role);
        }
    }
}
