<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Roles\Contracts;

use Igne\NovaPermissions\Exceptions\RoleChangeRefusedException;
use Igne\NovaPermissions\Roles\SpatieRoleStore;
use Igne\NovaPermissions\Roles\StoredRole;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;

/**
 * Where the roles live: the roles themselves, the permissions granted to them and the users that
 * hold them. Every method reads or writes within the configured guard only. The package binds
 * {@see SpatieRoleStore} when spatie/laravel-permission is registered; an app that keeps its roles
 * elsewhere binds its own.
 */
interface RoleStore
{
    /**
     * Every role, ordered by name.
     *
     * @return list<StoredRole>
     */
    public function roles(): array;

    public function find(string $key): ?StoredRole;

    public function create(string $name): StoredRole;

    public function rename(StoredRole $role, string $name): StoredRole;

    public function delete(StoredRole $role): void;

    /**
     * The names of the permissions granted to the role.
     *
     * @return list<string>
     */
    public function permissionNames(StoredRole $role): array;

    /**
     * @param  list<string>  $permissionNames
     *
     * @throws RoleChangeRefusedException with code unknown_permission for a name the store does
     *                                    not hold for the configured guard
     */
    public function grant(StoredRole $role, array $permissionNames): void;

    /**
     * @param  list<string>  $permissionNames
     */
    public function revoke(StoredRole $role, array $permissionNames): void;

    /**
     * One page of the users that hold the role, matched against the search when there is one.
     *
     * @return LengthAwarePaginator<int, Authorizable&Model>
     */
    public function holders(StoredRole $role, ?string $search, int $pageNumber, int $pageSize): LengthAwarePaginator;

    public function holderCount(StoredRole $role): int;

    /**
     * The roles the user holds, ordered by name.
     *
     * @return list<StoredRole>
     */
    public function rolesOf(Authorizable&Model $user): array;

    /**
     * Per role the user holds, keyed by role name and ordered by it, the names of the role's
     * permissions. Loads them in one go, not one query per role.
     *
     * @return array<string, list<string>>
     */
    public function rolePermissionNames(Authorizable&Model $user): array;

    /**
     * The names of the permissions granted to the user itself, not through a role.
     *
     * @return list<string>
     */
    public function directPermissionNames(Authorizable&Model $user): array;

    public function assign(Authorizable&Model $user, StoredRole $role): void;

    public function remove(Authorizable&Model $user, StoredRole $role): void;

    /**
     * Forget every cached permission and role, so the next check reads the store.
     */
    public function forgetCachedPermissions(): void;
}
