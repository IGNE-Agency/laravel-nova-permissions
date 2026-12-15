<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Roles;

use Igne\NovaPermissions\Exceptions\NovaPermissionsException;
use Igne\NovaPermissions\Exceptions\RoleChangeRefusedException;
use Igne\NovaPermissions\Roles\Contracts\RoleStore;
use Igne\NovaPermissions\Users\UserDirectory;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * The role store for apps on spatie/laravel-permission: spatie's role and permission models, every
 * query and every new role scoped to the configured guard with an explicit guard_name, because
 * spatie falls back to auth.defaults.guard, which may not be Nova's.
 */
final readonly class SpatieRoleStore implements RoleStore
{
    public function __construct(
        private PermissionRegistrar $registrar,
        private RoleGuard $guard,
        private UserDirectory $userDirectory,
        private Config $config,
    ) {}

    public function roles(): array
    {
        return array_values($this->roleQuery()
            ->orderBy('name')
            ->get()
            ->map(self::stored(...))
            ->all());
    }

    public function find(string $key): ?StoredRole
    {
        $role = $this->roleQuery()->whereKey($key)->first();

        return $role === null ? null : self::stored($role);
    }

    public function create(string $name): StoredRole
    {
        $roleClass = $this->roleClass();

        return self::stored($roleClass::query()->create(['name' => $name, 'guard_name' => $this->guard->name()]));
    }

    public function rename(StoredRole $role, string $name): StoredRole
    {
        $model = $this->model($role);
        $model->setAttribute('name', $name);
        $model->save();

        return self::stored($model);
    }

    public function delete(StoredRole $role): void
    {
        $this->model($role)->delete();
    }

    public function permissionNames(StoredRole $role): array
    {
        return self::names($this->model($role)->permissions()->pluck('name')->all());
    }

    public function grant(StoredRole $role, array $permissionNames): void
    {
        if ($permissionNames === []) {
            return;
        }

        $missing = array_values(array_diff($permissionNames, $this->storedPermissionNames($permissionNames)));

        if ($missing !== []) {
            throw RoleChangeRefusedException::unknownPermission($missing);
        }

        $this->model($role)->givePermissionTo($permissionNames);
    }

    public function revoke(StoredRole $role, array $permissionNames): void
    {
        if ($permissionNames === []) {
            return;
        }

        $this->model($role)->revokePermissionTo($permissionNames);
    }

    public function holders(StoredRole $role, ?string $search, int $pageNumber, int $pageSize): LengthAwarePaginator
    {
        /** @var LengthAwarePaginator<int, Authorizable&Model> */
        return $this->userDirectory
            ->matching($this->model($role)->users()->getQuery(), $search)
            ->paginate($pageSize, ['*'], 'pageNumber', $pageNumber);
    }

    public function holderCount(StoredRole $role): int
    {
        return $this->model($role)->users()->count();
    }

    public function rolesOf(Authorizable&Model $user): array
    {
        return array_values($this->roleQuery()
            ->whereIn($this->roleKeyName(), $this->pivotKeys($user, 'model_has_roles', $this->registrar->pivotRole))
            ->orderBy('name')
            ->get()
            ->map(self::stored(...))
            ->all());
    }

    public function rolePermissionNames(Authorizable&Model $user): array
    {
        return $this->roleQuery()
            ->whereIn($this->roleKeyName(), $this->pivotKeys($user, 'model_has_roles', $this->registrar->pivotRole))
            ->with('permissions')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(static fn (Role $role): array => [self::stored($role)->name => self::names($role->permissions->pluck('name')->all())])
            ->all();
    }

    public function directPermissionNames(Authorizable&Model $user): array
    {
        $permissionClass = $this->permissionClass();
        $keyName = (new $permissionClass)->getKeyName();

        return self::names($permissionClass::query()
            ->where('guard_name', $this->guard->name())
            ->whereIn($keyName, $this->pivotKeys($user, 'model_has_permissions', $this->registrar->pivotPermission))
            ->orderBy('name')
            ->pluck('name')
            ->all());
    }

    public function assign(Authorizable&Model $user, StoredRole $role): void
    {
        if (! method_exists($user, 'assignRole')) {
            throw NovaPermissionsException::userWithoutRoles($user::class);
        }

        $user->assignRole($this->model($role));
    }

    public function remove(Authorizable&Model $user, StoredRole $role): void
    {
        if (! method_exists($user, 'removeRole')) {
            throw NovaPermissionsException::userWithoutRoles($user::class);
        }

        $user->removeRole($this->model($role));
    }

    public function forgetCachedPermissions(): void
    {
        $this->registrar->forgetCachedPermissions();
    }

    /**
     * The names of the given list that are stored for the configured guard.
     *
     * @param  list<string>  $permissionNames
     * @return list<string>
     */
    private function storedPermissionNames(array $permissionNames): array
    {
        return self::names($this->permissionClass()::query()
            ->where('guard_name', $this->guard->name())
            ->whereIn('name', $permissionNames)
            ->pluck('name')
            ->all());
    }

    /**
     * The keys the user's rows in one of spatie's model pivot tables point at.
     */
    private function pivotKeys(Authorizable&Model $user, string $table, string $pivotColumn): QueryBuilder
    {
        return $user->getConnection()
            ->table($this->configString('permission.table_names.'.$table))
            ->where($this->configString('permission.column_names.model_morph_key'), $user->getKey())
            ->where('model_type', $user->getMorphClass())
            ->select($pivotColumn);
    }

    private function model(StoredRole $role): Role
    {
        return $this->roleQuery()->whereKey($role->key)->firstOrFail();
    }

    /**
     * @return Builder<Role>
     */
    private function roleQuery(): Builder
    {
        return $this->roleClass()::query()->where('guard_name', $this->guard->name());
    }

    private function roleKeyName(): string
    {
        $roleClass = $this->roleClass();

        return (new $roleClass)->getKeyName();
    }

    /**
     * @return class-string<Role>
     */
    private function roleClass(): string
    {
        $roleClass = $this->registrar->getRoleClass();

        return is_a($roleClass, Role::class, true)
            ? $roleClass
            : throw NovaPermissionsException::invalidConfig('permission.models.role', \sprintf('must be %s or a model that extends it', Role::class));
    }

    /**
     * @return class-string<Permission>
     */
    private function permissionClass(): string
    {
        $permissionClass = $this->registrar->getPermissionClass();

        return is_a($permissionClass, Permission::class, true)
            ? $permissionClass
            : throw NovaPermissionsException::invalidConfig('permission.models.permission', \sprintf('must be %s or a model that extends it', Permission::class));
    }

    private function configString(string $key): string
    {
        $value = $this->config->get($key);

        return \is_string($value) && $value !== '' ? $value : throw NovaPermissionsException::invalidConfig($key, 'must be a string');
    }

    private static function stored(Role $role): StoredRole
    {
        $key = $role->getKey();
        $name = $role->getAttribute('name');

        return new StoredRole(\is_int($key) || \is_string($key) ? (string) $key : '', \is_string($name) ? $name : '');
    }

    /**
     * @param  array<mixed>  $names
     * @return list<string>
     */
    private static function names(array $names): array
    {
        return array_values(array_filter($names, is_string(...)));
    }
}
