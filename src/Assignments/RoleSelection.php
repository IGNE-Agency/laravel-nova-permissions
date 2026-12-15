<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Assignments;

use Igne\NovaPermissions\Roles\StoredRole;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Database\Eloquent\Model;

/**
 * The roles chosen for a user against the roles they hold: which to add, which to take away and
 * which they hold afterwards.
 */
final readonly class RoleSelection
{
    /**
     * @param  list<StoredRole>  $added
     * @param  list<StoredRole>  $removed
     * @param  list<StoredRole>  $resulting
     */
    private function __construct(
        public Authorizable&Model $user,
        public array $added,
        public array $removed,
        public array $resulting,
    ) {}

    /**
     * @param  list<StoredRole>  $currentRoles
     * @param  list<StoredRole>  $chosenRoles
     */
    public static function of(Authorizable&Model $user, array $currentRoles, array $chosenRoles): self
    {
        return new self(
            $user,
            self::without($chosenRoles, $currentRoles),
            self::without($currentRoles, $chosenRoles),
            $chosenRoles,
        );
    }

    /**
     * The roles the selection adds or takes away.
     *
     * @return list<StoredRole>
     */
    public function changed(): array
    {
        return [...$this->removed, ...$this->added];
    }

    /**
     * @param  list<StoredRole>  $roles
     * @param  list<StoredRole>  $excluded
     * @return list<StoredRole>
     */
    private static function without(array $roles, array $excluded): array
    {
        $excludedKeys = array_map(static fn (StoredRole $role): string => $role->key, $excluded);

        return array_values(array_filter($roles, static fn (StoredRole $role): bool => ! \in_array($role->key, $excludedKeys, true)));
    }
}
