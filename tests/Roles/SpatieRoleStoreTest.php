<?php

declare(strict_types=1);

use Igne\NovaPermissions\Exceptions\RoleChangeRefusedException;
use Igne\NovaPermissions\Roles\Contracts\RoleStore;
use Igne\NovaPermissions\Roles\SpatieRoleStore;
use Igne\NovaPermissions\Roles\StoredRole;
use Igne\NovaPermissions\Tests\Fixtures\Enums\Space;
use Igne\NovaPermissions\Tests\Fixtures\Post;
use Igne\NovaPermissions\Tests\Fixtures\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->seedPermissions();
    $this->store = app(RoleStore::class);
});

it('is the bound store with spatie installed', function (): void {
    expect($this->store)->toBeInstanceOf(SpatieRoleStore::class);
});

it('lists the roles by name', function (): void {
    Role::create(['name' => 'Editor', 'guard_name' => 'web']);
    Role::create(['name' => 'Admin', 'guard_name' => 'web']);

    expect(array_map(static fn (StoredRole $role): string => $role->name, $this->store->roles()))->toBe(['Admin', 'Editor']);
});

it('finds a role by its key', function (): void {
    $role = Role::create(['name' => 'Editor', 'guard_name' => 'web']);

    expect($this->store->find((string) $role->getKey()))->toEqual(new StoredRole((string) $role->getKey(), 'Editor'))
        ->and($this->store->find('999'))->toBeNull();
});

it('creates, renames and deletes a role', function (): void {
    $created = $this->store->create('Finance');
    $renamed = $this->store->rename($created, 'Accounting');

    expect($renamed)->toEqual(new StoredRole($created->key, 'Accounting'))
        ->and(Role::findByName('Accounting', 'web'))->not->toBeNull();

    $this->store->delete($renamed);

    expect($this->store->find($created->key))->toBeNull();
});

it('grants and revokes permissions on a role', function (): void {
    $role = $this->store->create('Editor');
    $update = permission()->in(Space::ADMIN)->update(Post::class);
    $view = permission()->in(Space::ADMIN)->view(Post::class);

    $this->store->grant($role, [$update, $view]);
    $this->store->revoke($role, [$view]);

    expect($this->store->permissionNames($role))->toBe([$update]);
});

it('leaves a role alone for empty grants and revokes', function (): void {
    $role = $this->store->create('Editor');

    $this->store->grant($role, []);
    $this->store->revoke($role, []);

    expect($this->store->permissionNames($role))->toBe([]);
});

it('assigns a role to a user and removes it', function (): void {
    $user = User::factory()->create();
    $editor = $this->store->create('Editor');
    $admin = $this->store->create('Admin');

    $this->store->assign($user, $editor);
    $this->store->assign($user, $admin);

    expect($this->store->rolesOf($user))->toEqual([$admin, $editor]);

    $this->store->remove($user, $admin);

    expect($this->store->rolesOf($user->fresh()))->toEqual([$editor]);
});

it('counts and pages the holders of a role, matched against the search', function (): void {
    $role = $this->store->create('Editor');
    $users = collect(['Anna', 'Bob', 'Carla'])->map(static fn (string $name): User => User::factory()->create(['name' => $name]));
    $users->each(fn (User $user) => $this->store->assign($user, $role));
    User::factory()->create(['name' => 'Anne without the role']);

    $page = $this->store->holders($role, null, 2, 2);

    expect($this->store->holderCount($role))->toBe(3)
        ->and($page->total())->toBe(3)
        ->and($page->currentPage())->toBe(2)
        ->and(collect($page->items())->pluck('name')->all())->toBe(['Carla'])
        ->and(collect($this->store->holders($role, 'ann', 1, 25)->items())->pluck('name')->all())->toBe(['Anna'])
        ->and(collect($this->store->holders($role, $users[1]->email, 1, 25)->items())->pluck('name')->all())->toBe(['Bob']);
});

it('reads the user\'s direct permissions, not those through a role', function (): void {
    $user = User::factory()->create();
    $role = $this->store->create('Editor');
    $this->store->grant($role, [permission()->in(Space::ADMIN)->view(Post::class)]);
    $this->store->assign($user, $role);
    $user->givePermissionTo(permission()->in(Space::ADMIN)->delete(Post::class));

    expect($this->store->directPermissionNames($user))->toBe([permission()->in(Space::ADMIN)->delete(Post::class)]);
});

it('reads and writes the configured guard only', function (): void {
    config()->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'users']);
    config()->set('nova-permissions.guard', 'admin');
    Role::create(['name' => 'Web editor', 'guard_name' => 'web']);
    $name = permission()->in(Space::ADMIN)->view(Post::class);
    Permission::create(['name' => $name, 'guard_name' => 'admin']);
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findByName($name, 'web'));

    $role = $this->store->create('Admin editor');
    $this->store->grant($role, [$name]);
    $this->store->assign($user, $role);

    expect($this->store->roles())->toEqual([$role])
        ->and(Role::findByName('Admin editor', 'admin')->getAttribute('guard_name'))->toBe('admin')
        ->and($this->store->rolesOf($user))->toEqual([$role])
        ->and($this->store->directPermissionNames($user))->toBe([])
        ->and($this->store->find((string) Role::findByName('Web editor', 'web')->getKey()))->toBeNull();
});

it('makes a grant visible to the next check after flushing the cache', function (): void {
    $user = User::factory()->create();
    $role = $this->store->create('Editor');
    $this->store->assign($user, $role);
    $name = permission()->in(Space::ADMIN)->access();

    expect($user->can($name))->toBeFalse();

    $this->store->grant($role, [$name]);
    $this->store->forgetCachedPermissions();

    expect(User::query()->findOrFail($user->getKey())->can($name))->toBeTrue();
});

it('refuses to grant a permission the guard does not hold', function (): void {
    $role = $this->store->create('Editor');

    $this->store->grant($role, ['admin:post:fly']);
})->throws(RoleChangeRefusedException::class, 'These permissions do not exist: admin:post:fly.');

it('gives the permission names of every role a user holds, keyed by role name', function (): void {
    $user = User::factory()->create();
    $writer = $this->store->create('Writer');
    $editor = $this->store->create('Editor');
    $this->store->grant($writer, ['admin:post:create']);
    $this->store->grant($editor, ['admin:post:update', 'admin:post:view']);
    $this->store->create('Unassigned');

    $this->store->assign($user, $writer);
    $this->store->assign($user, $editor);

    expect($this->store->rolePermissionNames($user))->toEqual([
        'Editor' => ['admin:post:update', 'admin:post:view'],
        'Writer' => ['admin:post:create'],
    ]);
});
