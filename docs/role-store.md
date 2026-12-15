# Role store

The package reads and writes roles through one contract, `Igne\NovaPermissions\Roles\Contracts\RoleStore`. laravel-permissions stores nothing, so the store is where the roles, their permissions and the users that hold them live.

## The contract

One job per method, every one within the configured guard:

| Method | What it does |
|---|---|
| `roles()` | Every role, ordered by name, as `StoredRole` (`key`, `name`). |
| `find($key)` | One role by its key, or null. |
| `create($name)`, `rename($role, $name)`, `delete($role)` | Create, rename and delete a role. |
| `permissionNames($role)` | The names of the permissions granted to the role. |
| `grant($role, $names)`, `revoke($role, $names)` | Grant and revoke permissions on the role. |
| `holders($role, $search, $pageNumber, $pageSize)` | One page of the users that hold the role. |
| `holderCount($role)` | How many users hold the role. |
| `rolesOf($user)` | The roles the user holds. |
| `rolePermissionNames($user)` | Per role the user holds, keyed by role name, its permission names, loaded without a query per role. |
| `directPermissionNames($user)` | The permissions granted to the user itself, not through a role. |
| `assign($user, $role)`, `remove($user, $role)` | Give a user a role and take it away. |
| `forgetCachedPermissions()` | Forget every cached permission, so the next check reads the store. |

The store only stores. Who may do what is decided by the role edit rule, and the package's actions call the store after the rule allowed it.

## spatie/laravel-permission

With spatie's provider registered, the package binds `SpatieRoleStore`. It uses the role and permission models spatie is configured with (`permission.models`), which must be spatie's or extend them, and the user model needs spatie's `HasRoles` trait.

## Writing your own

An app that keeps its roles elsewhere implements `RoleStore` and binds it in a service provider's `register()`:

```php
$this->app->bind(RoleStore::class, MyRoleStore::class);
```

A store the app binds always wins: the package binds spatie's with `bindIf`. Without spatie and without a binding, resolving the store throws a `NovaPermissionsException` that says what to bind.

## Guard

Every role and permission the package reads or writes belongs to one guard: `nova-permissions.guard`, or `auth.defaults.guard` when it is null. Spatie falls back to the default guard for every query without a `guard_name`, which may not be the guard Nova runs on, so the spatie store names the guard explicitly in every query and every new role. Seed your permissions for the same guard.

## The manage permission

The package adds one permission subject of its own to `permissions.subjects`: `RoleManagementPermission::MANAGE`, rendered as `admin:manageRoles` in a space named `admin`. A user needs it to open the role management tool. It exists in every space of the `permissions.spaces` enum, or only in the spaces listed in `nova-permissions.spaces`. Because it is a permission in spaces, laravel-permissions' `permissions.spaces` key must name the app's space enum. Seed it with the rest: `permissions()->all()` includes it.

## Octane and several servers

Spatie caches every permission and role. The package flushes that cache after every change it commits, but the flush only reaches the cache store, not memory other workers already hold:

- On Octane, enable spatie's `register_octane_reset_listener` in `config/permission.php`, so every request starts with a fresh registrar.
- With more than one server, use a shared cache store (Redis, the database) for spatie's cache (`permission.cache.store`), not `file` or `array`.
