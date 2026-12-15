<?php

declare(strict_types=1);

use Igne\NovaPermissions\Exceptions\NovaPermissionsException;
use Igne\NovaPermissions\Fields\Roles;
use Igne\NovaPermissions\Roles\Contracts\RoleStore;
use Igne\NovaPermissions\Roles\StoredRole;
use Igne\NovaPermissions\Tests\Fixtures\Post;
use Igne\NovaPermissions\Tests\Fixtures\User;

const USERS_API = '/nova-api/users';

beforeEach(function (): void {
    $this->seedPermissions();
    $this->managers = $this->managerRole();
    $this->editors = $this->role('Editors', 'admin:access', 'admin:post:update');
    $this->writers = $this->role('Writers', 'admin:access', 'admin:post:create');
    $this->manager = $this->userWith($this->managers);
    $this->store = app(RoleStore::class);
});

/**
 * The roles field of a list of serialized Nova fields.
 *
 * @param  list<array<string, mixed>>  $fields
 * @return array<string, mixed>
 */
function rolesField(array $fields): array
{
    return collect($fields)->firstWhere('attribute', 'roles');
}

/**
 * @param  list<StoredRole>  $roles
 */
function roleKeys(StoredRole ...$roles): string
{
    return json_encode(array_map(static fn (StoredRole $role): string => $role->key, $roles), \JSON_THROW_ON_ERROR);
}

describe('display', function (): void {
    it('shows the roles a user holds on detail', function (): void {
        $colleague = $this->userWith($this->writers, $this->editors);

        $response = $this->actingAs($this->manager)->getJson(USERS_API.'/'.$colleague->getKey())->assertOk();

        expect(rolesField($response->json('resource.fields'))['value'])->toBe([
            ['key' => $this->editors->key, 'name' => 'Editors'],
            ['key' => $this->writers->key, 'name' => 'Writers'],
        ]);
    });

    it('shows the roles of every user on the index', function (): void {
        $this->userWith($this->editors);

        $response = $this->actingAs($this->manager)->getJson(USERS_API)->assertOk();

        expect(collect($response->json('resources'))->map(fn (array $resource): array => rolesField($resource['fields'])['value'])->all())
            ->toEqualCanonicalizing([
                [['key' => $this->managers->key, 'name' => 'Managers']],
                [['key' => $this->editors->key, 'name' => 'Editors']],
            ]);
    });
});

describe('form', function (): void {
    it('offers every role with whether the editor may assign it', function (): void {
        $colleague = $this->userWith($this->editors);

        $response = $this->actingAs($this->manager)->getJson(USERS_API.'/'.$colleague->getKey().'/update-fields?editing=true&editMode=update')->assertOk();
        $field = rolesField($response->json('fields'));

        expect($field['readonly'])->toBeFalse()
            ->and($field['value'])->toBe([['key' => $this->editors->key, 'name' => 'Editors']])
            ->and(collect($field['options'])->keyBy('name')->map(fn (array $option): array => [$option['assignable'], $option['reason'] !== null])->all())
            ->toBe([
                'Editors' => [true, false],
                'Managers' => [false, true],
                'Writers' => [true, false],
            ]);
    });

    it('offers the roles on the create form', function (): void {
        $response = $this->actingAs($this->manager)->getJson(USERS_API.'/creation-fields?editing=true&editMode=create')->assertOk();
        $field = rolesField($response->json('fields'));

        expect($field['value'])->toBe([])
            ->and(collect($field['options'])->pluck('name')->all())->toBe(['Editors', 'Managers', 'Writers']);
    });

    it('makes the editor\'s own roles read-only', function (): void {
        $response = $this->actingAs($this->manager)->getJson(USERS_API.'/'.$this->manager->getKey().'/update-fields?editing=true&editMode=update')->assertOk();
        $field = rolesField($response->json('fields'));

        expect($field['readonly'])->toBeTrue()
            ->and(collect($field['options'])->pluck('assignable')->unique()->all())->toBe([false]);
    });
});

describe('create', function (): void {
    it('creates a user with roles', function (): void {
        $this->actingAs($this->manager)->postJson(USERS_API, [
            'name' => 'Anna',
            'email' => 'anna@example.test',
            'password' => 'secret-password',
            'roles' => roleKeys($this->editors, $this->writers),
        ])->assertCreated();

        $anna = User::query()->where('email', 'anna@example.test')->sole();

        expect($this->store->rolesOf($anna))->toEqual([$this->editors, $this->writers]);
    });

    it('creates a user without roles', function (): void {
        $this->actingAs($this->manager)->postJson(USERS_API, [
            'name' => 'Anna',
            'email' => 'anna@example.test',
            'password' => 'secret-password',
            'roles' => '[]',
        ])->assertCreated();

        expect($this->store->rolesOf(User::query()->where('email', 'anna@example.test')->sole()))->toBe([]);
    });

    it('refuses a role the editor may not assign, and creates no user', function (): void {
        $this->actingAs($this->manager)->postJson(USERS_API, [
            'name' => 'Anna',
            'email' => 'anna@example.test',
            'password' => 'secret-password',
            'roles' => roleKeys($this->managers),
        ])->assertUnprocessable()
            ->assertJsonPath('errors.roles.0', fn (string $reason): bool => str_starts_with($reason, 'You hold this role yourself'));

        expect(User::query()->where('email', 'anna@example.test')->exists())->toBeFalse();
    });
});

describe('update', function (): void {
    it('adds the chosen roles and takes the dropped ones away', function (): void {
        $colleague = $this->userWith($this->editors);

        $this->actingAs($this->manager)->putJson(USERS_API.'/'.$colleague->getKey(), [
            'name' => $colleague->name,
            'email' => $colleague->email,
            'roles' => roleKeys($this->writers),
        ])->assertOk();

        expect($this->store->rolesOf($colleague))->toEqual([$this->writers]);
    });

    it('takes every role away', function (): void {
        $colleague = $this->userWith($this->editors, $this->writers);

        $this->actingAs($this->manager)->putJson(USERS_API.'/'.$colleague->getKey(), [
            'name' => $colleague->name,
            'email' => $colleague->email,
            'roles' => '[]',
        ])->assertOk();

        expect($this->store->rolesOf($colleague))->toBe([]);
    });

    it('ignores the roles sent for the editor themselves', function (): void {
        $this->actingAs($this->manager)->putJson(USERS_API.'/'.$this->manager->getKey(), [
            'name' => $this->manager->name,
            'email' => $this->manager->email,
            'roles' => roleKeys($this->editors),
        ])->assertOk();

        expect($this->store->rolesOf($this->manager))->toEqual([$this->managers]);
    });

    it('refuses to take away a role the editor may not assign', function (): void {
        $colleague = $this->userWith($this->managers);

        $this->actingAs($this->manager)->putJson(USERS_API.'/'.$colleague->getKey(), [
            'name' => $colleague->name,
            'email' => $colleague->email,
            'roles' => '[]',
        ])->assertUnprocessable()
            ->assertJsonPath('errors.roles.0', fn (string $reason): bool => str_starts_with($reason, 'You hold this role yourself'));

        expect($this->store->rolesOf($colleague))->toEqual([$this->managers]);
    });

    it('refuses roles that reach into two exclusive spaces', function (): void {
        $staff = $this->role('Staff', 'staff:access');
        $customers = $this->role('Customers', 'customer:access');
        $colleague = $this->userWith($staff);

        $this->actingAs($this->manager)->putJson(USERS_API.'/'.$colleague->getKey(), [
            'name' => $colleague->name,
            'email' => $colleague->email,
            'roles' => roleKeys($staff, $customers),
        ])->assertUnprocessable()
            ->assertJsonPath('errors.roles.0', __('nova-permissions::refusals.exclusive_space_conflict'));

        expect($this->store->rolesOf($colleague))->toEqual([$staff]);
    });

    it('switches a user from one exclusive space to another', function (): void {
        $staff = $this->role('Staff', 'staff:access');
        $customers = $this->role('Customers', 'customer:access');
        $colleague = $this->userWith($staff);

        $this->actingAs($this->manager)->putJson(USERS_API.'/'.$colleague->getKey(), [
            'name' => $colleague->name,
            'email' => $colleague->email,
            'roles' => roleKeys($customers),
        ])->assertOk();

        expect($this->store->rolesOf($colleague))->toEqual([$customers]);
    });

    it('refuses a direct permission and a role in two exclusive spaces', function (): void {
        $customers = $this->role('Customers', 'customer:access');
        $colleague = User::factory()->create();
        $colleague->givePermissionTo('staff:access');

        $this->actingAs($this->manager)->putJson(USERS_API.'/'.$colleague->getKey(), [
            'name' => $colleague->name,
            'email' => $colleague->email,
            'roles' => roleKeys($customers),
        ])->assertUnprocessable()
            ->assertJsonPath('errors.roles.0', __('nova-permissions::refusals.exclusive_space_conflict'));
    });

    it('refuses a selection that is not a list of known roles', function (string $roles): void {
        $colleague = $this->userWith($this->editors);

        $this->actingAs($this->manager)->putJson(USERS_API.'/'.$colleague->getKey(), [
            'name' => $colleague->name,
            'email' => $colleague->email,
            'roles' => $roles,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('roles');

        expect($this->store->rolesOf($colleague))->toEqual([$this->editors]);
    })->with([
        'not json' => ['editors'],
        'not a list' => ['{"a":"1"}'],
        'not strings' => ['[1]'],
        'an unknown role' => ['["999"]'],
    ]);
});

describe('authorization', function (): void {
    it('refuses every change by an editor who may not manage roles', function (): void {
        $editor = $this->userWith($this->editors);
        $colleague = User::factory()->create();

        $this->actingAs($editor)->putJson(USERS_API.'/'.$colleague->getKey(), [
            'name' => $colleague->name,
            'email' => $colleague->email,
            'roles' => roleKeys($this->writers),
        ])->assertUnprocessable()
            ->assertJsonPath('errors.roles.0', __('nova-permissions::rules.no_permission'));

        expect($this->store->rolesOf($colleague))->toBe([]);
    });

    it('accepts the unchanged roles from an editor who may not manage roles', function (): void {
        $editor = $this->userWith($this->editors);
        $colleague = $this->userWith($this->writers);

        $this->actingAs($editor)->putJson(USERS_API.'/'.$colleague->getKey(), [
            'name' => 'Renamed',
            'email' => $colleague->email,
            'roles' => roleKeys($this->writers),
        ])->assertOk();

        expect($colleague->fresh()?->name)->toBe('Renamed')
            ->and($this->store->rolesOf($colleague))->toEqual([$this->writers]);
    });
});

it('refuses to sit on a resource of something other than a user', function (): void {
    $post = new Post;
    $post->exists = true;

    Roles::make('Roles')->resolve($post);
})->throws(NovaPermissionsException::class, 'The roles field shows the roles of a user');
