<?php

declare(strict_types=1);

use Igne\NovaPermissions\Exceptions\RoleChangeRefusedException;
use Igne\NovaPermissions\Roles\Contracts\RoleStore;
use Igne\NovaPermissions\Rules\RoleEditRule;
use Igne\NovaPermissions\Tests\Fixtures\Enums\Role;
use Igne\NovaPermissions\Tests\Fixtures\Rules\EditAnyRoleRule;
use Igne\NovaPermissions\Tests\Fixtures\User;

const ROLES_API = '/nova-vendor/nova-permissions/roles';

beforeEach(function (): void {
    $this->seedPermissions();
    $this->managers = $this->managerRole();
    $this->editors = $this->role('Editors', 'admin:access', 'admin:post:update');
    $this->manager = $this->userWith($this->managers);
    $this->store = app(RoleStore::class);
});

describe('GET roles', function (): void {
    it('lists the roles with their summary and whether the manager may edit them', function (): void {
        $this->actingAs($this->manager)->getJson(ROLES_API)
            ->assertOk()
            ->assertJsonPath('meta.mayCreate', true)
            ->assertJsonPath('data.0.name', 'Editors')
            ->assertJsonPath('data.0.mayEdit', true)
            ->assertJsonPath('data.0.editDenialReason', null)
            ->assertJsonPath('data.0.summary.0.space', 'admin')
            ->assertJsonPath('data.0.summary.0.state', 'partial')
            ->assertJsonPath('data.0.summary.0.grantedNames', ['admin:access', 'admin:post:update'])
            ->assertJsonPath('data.0.summary.1.state', 'none')
            ->assertJsonPath('data.1.name', 'Managers')
            ->assertJsonPath('data.1.mayEdit', false)
            ->assertJsonPath('data.1.editDenialReason', fn (string $reason): bool => str_starts_with($reason, 'You hold this role yourself'));
    });

    it('marks app roles', function (): void {
        config()->set('nova-permissions.app_roles', Role::class);
        $this->role(Role::ADMIN->value);

        $roles = collect($this->actingAs($this->manager)->getJson(ROLES_API)->json('data'))->pluck('isAppRole', 'name');

        expect($roles->all())->toBe(['Editors' => false, 'Managers' => false, 'admin' => true]);
    });
});

describe('GET tree', function (): void {
    it('returns the permission tree', function (): void {
        $this->actingAs($this->manager)->getJson('/nova-vendor/nova-permissions/tree')
            ->assertOk()
            ->assertJsonPath('data.0.key', 'admin')
            ->assertJsonPath('data.0.subjects.0.permissions.0', ['name' => 'admin:access', 'label' => 'Access', 'action' => null, 'scope' => null])
            ->assertJsonPath('data.0.subjects.2.label', 'Posts');
    });
});

describe('GET roles/{role}', function (): void {
    it('returns the role with its permissions, implied names and what the manager may do', function (): void {
        $this->actingAs($this->manager)->getJson(ROLES_API.'/'.$this->editors->key)
            ->assertOk()
            ->assertJsonPath('data.name', 'Editors')
            ->assertJsonPath('data.permissionNames', ['admin:access', 'admin:post:update'])
            ->assertJsonPath('data.impliedBy', ['admin:post:viewAny' => ['admin:post:update'], 'admin:post:view' => ['admin:post:update']])
            ->assertJsonPath('data.holderCount', 0)
            ->assertJsonPath('data.mayEdit', true)
            ->assertJsonPath('data.mayRename', true)
            ->assertJsonPath('data.mayDelete', true)
            ->assertJsonPath('data.ungrantable', []);
    });

    it('returns a role the manager holds as read-only, with the reasons', function (): void {
        $this->actingAs($this->manager)->getJson(ROLES_API.'/'.$this->managers->key)
            ->assertOk()
            ->assertJsonPath('data.holderCount', 1)
            ->assertJsonPath('data.mayEdit', false)
            ->assertJsonPath('data.mayRename', false)
            ->assertJsonPath('data.mayDelete', false)
            ->assertJsonPath('data.editDenialReason', fn (string $reason): bool => str_starts_with($reason, 'You hold this role yourself'));
    });

    it('lists the permissions the manager may not grant', function (): void {
        app()->bind(RoleEditRule::class, EditAnyRoleRule::class);

        $this->actingAs($this->manager)->getJson(ROLES_API.'/'.$this->editors->key)
            ->assertJsonPath('data.ungrantable', ['admin:manageRoles' => 'You may not grant this permission.']);
    });

    it('is a 404 for a role that does not exist', function (): void {
        $this->actingAs($this->manager)->getJson(ROLES_API.'/999')->assertNotFound();
    });
});

describe('POST roles', function (): void {
    it('creates an empty role', function (): void {
        $this->actingAs($this->manager)->postJson(ROLES_API, ['name' => ' Finance '])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Finance')
            ->assertJsonPath('data.permissionNames', []);

        expect(collect($this->store->roles())->pluck('name')->all())->toContain('Finance');
    });

    it('refuses an empty name and a name in use as problems', function (array $payload, string $field): void {
        $this->actingAs($this->manager)->postJson(ROLES_API, $payload)
            ->assertUnprocessable()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonPath('status', 422)
            ->assertJsonStructure(['errors' => [$field]]);
    })->with([
        'empty' => [['name' => ''], 'name'],
        'missing' => [[], 'name'],
        'in use' => [['name' => 'editors'], 'name'],
        'too long' => [['name' => str_repeat('a', 256)], 'name'],
    ]);
});

describe('PATCH roles/{role}', function (): void {
    it('renames a role', function (): void {
        $this->actingAs($this->manager)->patchJson(ROLES_API.'/'.$this->editors->key, ['name' => 'Writers'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Writers');
    });

    it('lets a role keep its own name', function (): void {
        $this->actingAs($this->manager)->patchJson(ROLES_API.'/'.$this->editors->key, ['name' => 'Editors'])->assertOk();
    });

    it('refuses a name another role has', function (): void {
        $this->actingAs($this->manager)->patchJson(ROLES_API.'/'.$this->editors->key, ['name' => 'Managers'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'A role with this name already exists.');
    });

    it('refuses to rename an app role', function (): void {
        config()->set('nova-permissions.app_roles', Role::class);
        $appRole = $this->role(Role::EDITOR->value);

        $this->actingAs($this->manager)->patchJson(ROLES_API.'/'.$appRole->key, ['name' => 'Writers'])
            ->assertForbidden()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('code', RoleChangeRefusedException::ROLE_LOCKED)
            ->assertJsonPath('detail', 'The app relies on this role, so it cannot be renamed.');
    });

    it('refuses to rename a role the manager holds', function (): void {
        $this->actingAs($this->manager)->patchJson(ROLES_API.'/'.$this->managers->key, ['name' => 'Bosses'])
            ->assertForbidden()
            ->assertJsonPath('code', RoleChangeRefusedException::ROLE_LOCKED);
    });
});

describe('DELETE roles/{role}', function (): void {
    it('deletes a role nobody holds', function (): void {
        $this->actingAs($this->manager)->deleteJson(ROLES_API.'/'.$this->editors->key)->assertNoContent();

        expect($this->store->find($this->editors->key))->toBeNull();
    });

    it('refuses to delete a role users still hold', function (): void {
        $this->userWith($this->editors);
        $this->userWith($this->editors);

        $this->actingAs($this->manager)->deleteJson(ROLES_API.'/'.$this->editors->key)
            ->assertConflict()
            ->assertJsonPath('code', RoleChangeRefusedException::ROLE_HAS_HOLDERS)
            ->assertJsonPath('detail', '2 users still have this role. Remove it from them first.');

        expect($this->store->find($this->editors->key))->not->toBeNull();
    });

    it('refuses to delete an app role or a role the manager holds', function (): void {
        config()->set('nova-permissions.app_roles', Role::class);
        $appRole = $this->role(Role::EDITOR->value);

        $this->actingAs($this->manager)->deleteJson(ROLES_API.'/'.$appRole->key)->assertForbidden()->assertJsonPath('code', RoleChangeRefusedException::ROLE_LOCKED);
        $this->actingAs($this->manager)->deleteJson(ROLES_API.'/'.$this->managers->key)->assertForbidden()->assertJsonPath('code', RoleChangeRefusedException::ROLE_LOCKED);
    });
});

describe('copying', function (): void {
    it('previews nothing to leave out under the default rule', function (): void {
        $this->actingAs($this->manager)->postJson(ROLES_API.'/'.$this->managers->key.'/copy-preview')
            ->assertOk()
            ->assertJsonPath('data.ungrantable', []);
    });

    it('copies the manager\'s own role with every permission', function (): void {
        $this->actingAs($this->manager)->postJson(ROLES_API.'/'.$this->managers->key.'/copy', ['name' => 'Managers copy'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Managers copy')
            ->assertJsonPath('data.permissionNames', $this->store->permissionNames($this->managers))
            ->assertJsonPath('data.mayEdit', true);
    });

    it('leaves out the permissions the manager may not grant, and previews them', function (): void {
        app()->bind(RoleEditRule::class, EditAnyRoleRule::class);

        $this->actingAs($this->manager)->postJson(ROLES_API.'/'.$this->managers->key.'/copy-preview')
            ->assertJsonPath('data.ungrantable', ['admin:manageRoles']);
        $this->actingAs($this->manager)->postJson(ROLES_API.'/'.$this->managers->key.'/copy', ['name' => 'Managers copy'])
            ->assertCreated()
            ->assertJsonPath('data.permissionNames', ['admin:access']);
    });

    it('needs a free name for the copy', function (): void {
        $this->actingAs($this->manager)->postJson(ROLES_API.'/'.$this->managers->key.'/copy', ['name' => 'Editors'])->assertUnprocessable();
    });
});

describe('PATCH roles/{role}/permissions', function (): void {
    it('grants and revokes as a diff', function (): void {
        $this->actingAs($this->manager)->patchJson(ROLES_API.'/'.$this->editors->key.'/permissions', [
            'grant' => ['admin:post:create'],
            'revoke' => ['admin:post:update'],
        ])
            ->assertOk()
            ->assertJsonPath('data.permissionNames', ['admin:access', 'admin:post:create']);
    });

    it('keeps both of two diffs on the same role', function (): void {
        $this->actingAs($this->manager)->patchJson(ROLES_API.'/'.$this->editors->key.'/permissions', ['grant' => ['admin:post:create'], 'revoke' => []])->assertOk();
        $this->actingAs($this->manager)->patchJson(ROLES_API.'/'.$this->editors->key.'/permissions', ['grant' => ['admin:post:delete'], 'revoke' => []])->assertOk();

        expect($this->store->permissionNames($this->editors))->toEqualCanonicalizing(['admin:access', 'admin:post:update', 'admin:post:create', 'admin:post:delete']);
    });

    it('refuses a name that does not exist', function (): void {
        $this->actingAs($this->manager)->patchJson(ROLES_API.'/'.$this->editors->key.'/permissions', ['grant' => ['admin:post:fly'], 'revoke' => []])
            ->assertUnprocessable()
            ->assertJsonPath('code', RoleChangeRefusedException::UNKNOWN_PERMISSION)
            ->assertJsonPath('detail', 'These permissions do not exist: admin:post:fly.');
    });

    it('refuses a name the configured guard does not hold', function (): void {
        config()->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'users']);
        config()->set('nova-permissions.guard', 'admin');
        $adminRole = $this->store->create('Admin guard role');

        $this->actingAs($this->manager)->patchJson(ROLES_API.'/'.$adminRole->key.'/permissions', ['grant' => ['admin:post:create'], 'revoke' => []])
            ->assertUnprocessable()
            ->assertJsonPath('code', RoleChangeRefusedException::UNKNOWN_PERMISSION);
    });

    it('refuses invalid input', function (): void {
        $this->actingAs($this->manager)->patchJson(ROLES_API.'/'.$this->editors->key.'/permissions', ['grant' => 'admin:post:create'])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonStructure(['errors' => ['grant', 'revoke']]);
    });

    it('refuses to change a role the manager holds', function (): void {
        $this->actingAs($this->manager)->patchJson(ROLES_API.'/'.$this->managers->key.'/permissions', ['grant' => ['admin:post:create'], 'revoke' => []])
            ->assertForbidden()
            ->assertJsonPath('code', RoleChangeRefusedException::ROLE_LOCKED);

        expect($this->store->permissionNames($this->managers))->not->toContain('admin:post:create');
    });

    it('refuses a permission the rule says the manager may not grant', function (): void {
        app()->bind(RoleEditRule::class, EditAnyRoleRule::class);

        $this->actingAs($this->manager)->patchJson(ROLES_API.'/'.$this->editors->key.'/permissions', ['grant' => ['admin:post:create', 'admin:manageRoles'], 'revoke' => []])
            ->assertForbidden()
            ->assertJsonPath('code', RoleChangeRefusedException::PERMISSION_NOT_GRANTABLE);

        expect($this->store->permissionNames($this->editors))->not->toContain('admin:post:create');
    });

    it('refuses a role that would reach into two exclusive spaces', function (): void {
        $this->actingAs($this->manager)->patchJson(ROLES_API.'/'.$this->editors->key.'/permissions', ['grant' => ['staff:access', 'customer:post:view'], 'revoke' => []])
            ->assertConflict()
            ->assertJsonPath('code', RoleChangeRefusedException::EXCLUSIVE_SPACE_CONFLICT);

        expect($this->store->permissionNames($this->editors))->not->toContain('staff:access');
    });

    it('refuses a grant that gives one of the role\'s users two exclusive spaces', function (): void {
        $customers = $this->role('Customers', 'customer:access');
        $this->userWith($this->editors, $customers);

        $this->actingAs($this->manager)->patchJson(ROLES_API.'/'.$this->editors->key.'/permissions', ['grant' => ['staff:access'], 'revoke' => []])
            ->assertConflict()
            ->assertJsonPath('code', RoleChangeRefusedException::EXCLUSIVE_SPACE_CONFLICT)
            ->assertJsonPath('detail', 'This change would give a user access to two spaces that may not be combined.');
    });

    it('makes a grant visible to the role\'s users after the commit', function (): void {
        $editor = $this->userWith($this->editors);

        expect($editor->can('admin:post:create'))->toBeFalse();

        $this->actingAs($this->manager)->patchJson(ROLES_API.'/'.$this->editors->key.'/permissions', ['grant' => ['admin:post:create'], 'revoke' => []])->assertOk();

        expect(User::query()->findOrFail($editor->getKey())->can('admin:post:create'))->toBeTrue();
    });
});
