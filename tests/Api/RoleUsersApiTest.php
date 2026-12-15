<?php

declare(strict_types=1);

use Igne\NovaPermissions\Exceptions\RoleChangeRefusedException;
use Igne\NovaPermissions\Roles\Contracts\RoleStore;
use Igne\NovaPermissions\Tests\Fixtures\User;

const ROLE_USERS_API = '/nova-vendor/nova-permissions/roles';

beforeEach(function (): void {
    $this->seedPermissions();
    $this->managers = $this->managerRole();
    $this->editors = $this->role('Editors', 'admin:access', 'admin:post:update');
    $this->manager = $this->userWith($this->managers);
    $this->manager->update(['name' => 'Mia Manager']);
    $this->store = app(RoleStore::class);
});

describe('GET roles/{role}/users', function (): void {
    it('pages the users of a role, with whether the manager may remove each', function (): void {
        $anna = $this->userWith($this->editors);
        $anna->update(['name' => 'Anna']);
        $bob = $this->userWith($this->editors);
        $bob->update(['name' => 'Bob']);

        $this->actingAs($this->manager)->getJson(ROLE_USERS_API.'/'.$this->editors->key.'/users?pageSize=1&pageNumber=2')
            ->assertOk()
            ->assertJsonPath('data', [['key' => (string) $bob->getKey(), 'title' => 'Bob', 'mayRemove' => true, 'removeDenialReason' => null]])
            ->assertJsonPath('meta', ['pageNumber' => 2, 'pageSize' => 1, 'lastPage' => 2, 'total' => 2]);
    });

    it('searches the users of a role', function (): void {
        $this->userWith($this->editors)->update(['name' => 'Anna']);
        $this->userWith($this->editors)->update(['name' => 'Bob']);

        $this->actingAs($this->manager)->getJson(ROLE_USERS_API.'/'.$this->editors->key.'/users?search=bo')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Bob');
    });

    it('says why the manager may not remove themselves', function (): void {
        $this->actingAs($this->manager)->getJson(ROLE_USERS_API.'/'.$this->managers->key.'/users')
            ->assertJsonPath('data.0.title', 'Mia Manager')
            ->assertJsonPath('data.0.mayRemove', false)
            ->assertJsonPath('data.0.removeDenialReason', fn (string $reason): bool => str_starts_with($reason, 'You cannot change your own roles'));
    });

    it('refuses an invalid page', function (): void {
        $this->actingAs($this->manager)->getJson(ROLE_USERS_API.'/'.$this->editors->key.'/users?pageSize=500')
            ->assertUnprocessable()
            ->assertJsonPath('code', 'validation_failed');
    });
});

describe('GET users', function (): void {
    it('finds users to add by name or email', function (): void {
        $anna = User::factory()->create(['name' => 'Anna', 'email' => 'anna@example.test']);
        User::factory()->create(['name' => 'Bob']);

        $this->actingAs($this->manager)->getJson('/nova-vendor/nova-permissions/users?search=anna@')
            ->assertOk()
            ->assertJsonPath('data', [['key' => (string) $anna->getKey(), 'title' => 'Anna']])
            ->assertJsonPath('meta.total', 1);
    });
});

describe('POST roles/{role}/users', function (): void {
    it('gives a colleague a role', function (): void {
        $colleague = User::factory()->create();

        $this->actingAs($this->manager)->postJson(ROLE_USERS_API.'/'.$this->editors->key.'/users', ['user' => $colleague->getKey()])
            ->assertNoContent();

        expect($this->store->rolesOf($colleague))->toEqual([$this->editors]);
    });

    it('refuses a user that does not exist', function (): void {
        $this->actingAs($this->manager)->postJson(ROLE_USERS_API.'/'.$this->editors->key.'/users', ['user' => 999])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['user']]);
    });

    it('refuses to change the manager\'s own roles', function (): void {
        $this->actingAs($this->manager)->postJson(ROLE_USERS_API.'/'.$this->editors->key.'/users', ['user' => $this->manager->getKey()])
            ->assertForbidden()
            ->assertJsonPath('code', RoleChangeRefusedException::SELF_ASSIGNMENT);

        expect($this->store->rolesOf($this->manager))->toEqual([$this->managers]);
    });

    it('refuses to assign a role the manager holds', function (): void {
        $this->actingAs($this->manager)->postJson(ROLE_USERS_API.'/'.$this->managers->key.'/users', ['user' => User::factory()->create()->getKey()])
            ->assertForbidden()
            ->assertJsonPath('code', RoleChangeRefusedException::ROLE_LOCKED);
    });

    it('refuses a role that gives the user two exclusive spaces', function (): void {
        $staff = $this->role('Staff', 'staff:access');
        $customer = $this->userWith($this->role('Customers', 'customer:access'));

        $this->actingAs($this->manager)->postJson(ROLE_USERS_API.'/'.$staff->key.'/users', ['user' => $customer->getKey()])
            ->assertConflict()
            ->assertJsonPath('code', RoleChangeRefusedException::EXCLUSIVE_SPACE_CONFLICT);

        expect($this->store->rolesOf($customer))->toHaveCount(1);
    });
});

describe('DELETE roles/{role}/users/{user}', function (): void {
    it('takes a role away from a colleague', function (): void {
        $colleague = $this->userWith($this->editors);

        $this->actingAs($this->manager)->deleteJson(ROLE_USERS_API.'/'.$this->editors->key.'/users/'.$colleague->getKey())
            ->assertNoContent();

        expect($this->store->rolesOf($colleague))->toBe([]);
    });

    it('refuses to take a role away from the manager themselves', function (): void {
        $this->actingAs($this->manager)->deleteJson(ROLE_USERS_API.'/'.$this->managers->key.'/users/'.$this->manager->getKey())
            ->assertForbidden()
            ->assertJsonPath('code', RoleChangeRefusedException::SELF_ASSIGNMENT);
    });

    it('is a 404 for a user that does not exist', function (): void {
        $this->actingAs($this->manager)->deleteJson(ROLE_USERS_API.'/'.$this->editors->key.'/users/999')->assertNotFound();
    });
});

it('closes the copy-role loophole: copy your own role, extend the copy, then assign it to yourself', function (): void {
    $copy = $this->actingAs($this->manager)->postJson(ROLE_USERS_API.'/'.$this->managers->key.'/copy', ['name' => 'Managers plus'])
        ->assertCreated()
        ->json('data.key');

    $this->actingAs($this->manager)->patchJson(ROLE_USERS_API.'/'.$copy.'/permissions', ['grant' => ['admin:post:delete'], 'revoke' => []])
        ->assertOk();

    $this->actingAs($this->manager)->postJson(ROLE_USERS_API.'/'.$copy.'/users', ['user' => $this->manager->getKey()])
        ->assertForbidden()
        ->assertJsonPath('code', RoleChangeRefusedException::SELF_ASSIGNMENT);

    expect(User::query()->findOrFail($this->manager->getKey())->can('admin:post:delete'))->toBeFalse();
});
