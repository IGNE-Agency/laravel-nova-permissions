<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Guards;

use Igne\NovaPermissions\Roles\Contracts\RoleStore;
use Igne\NovaPermissions\Roles\StoredRole;
use Igne\Permissions\AccessGuard;
use Igne\Permissions\Contracts\SpaceEnum;
use Igne\Permissions\PermissionRegistry;

/**
 * The access guard's exclusive spaces applied to a role: a role must not reach into two spaces
 * that exclude each other, and a grant to it must not give one of its users such a pair.
 */
final readonly class ExclusiveSpaceCheck
{
    private const int HOLDER_PAGE_SIZE = 100;

    public function __construct(
        private PermissionRegistry $registry,
        private AccessGuard $accessGuard,
        private RoleStore $roleStore,
    ) {}

    /**
     * Whether the names reach into more than one exclusive space: the space's access, or a name
     * that needs it.
     *
     * @param  list<string>  $permissionNames
     */
    public function roleSpansExclusiveSpaces(array $permissionNames): bool
    {
        $spaces = array_filter(
            $this->registry->exclusiveSpaces(),
            fn (SpaceEnum $space): bool => collect($permissionNames)->contains(fn (string $name): bool => $this->reaches($name, $space)),
        );

        return \count($spaces) > 1;
    }

    /**
     * How many users of the role would hold access to two exclusive spaces after the grant.
     *
     * @param  list<string>  $grantedNames
     */
    public function conflictingHolders(StoredRole $role, array $grantedNames): int
    {
        $conflicting = 0;
        $pageNumber = 1;

        do {
            $holders = $this->roleStore->holders($role, null, $pageNumber, self::HOLDER_PAGE_SIZE);

            foreach ($holders->items() as $holder) {
                $conflicting += $this->accessGuard->wouldConflict($holder, $grantedNames) ? 1 : 0;
            }

            $pageNumber++;
        } while ($pageNumber <= $holders->lastPage());

        return $conflicting;
    }

    private function reaches(string $name, SpaceEnum $space): bool
    {
        return $name === $this->registry->accessName($space) || $this->registry->spaceRequiringAccess($name) === $space;
    }
}
