<?php

declare(strict_types=1);

use Igne\NovaPermissions\Exceptions\NovaPermissionsException;
use Igne\NovaPermissions\Fields\Permissions;
use Igne\NovaPermissions\Tests\Fixtures\Post;
use Igne\NovaPermissions\Tests\Fixtures\User;
use Igne\NovaPermissions\Users\PermissionSourceLookup;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->seedPermissions();
    $this->manager = $this->userWith($this->managerRole());
    $this->editors = $this->role('Editors', 'admin:access', 'admin:post:update');
    $this->writers = $this->role('Writers', 'admin:access', 'admin:post:create');
});

/**
 * The permissions field of a user's detail page.
 *
 * @return array<string, mixed>
 */
function permissionsFieldOf(User $viewer, User $user): array
{
    $fields = test()->actingAs($viewer)->getJson('/nova-api/users/'.$user->getKey())->assertOk()->json('resource.fields');

    return collect($fields)->firstWhere('attribute', 'permissions');
}

/**
 * Per permission name of the field's grouped permissions, its entry.
 *
 * @param  array<string, mixed>  $field
 * @return array<string, array<string, mixed>>
 */
function grantedByName(array $field): array
{
    return collect($field['granted'])
        ->flatMap(fn (array $space): array => $space['subjects'])
        ->flatMap(fn (array $subject): array => $subject['permissions'])
        ->keyBy('name')
        ->all();
}

it('lists every permission with the roles that grant it', function (): void {
    $field = permissionsFieldOf($this->manager, $this->userWith($this->editors, $this->writers));
    $granted = grantedByName($field);

    expect($granted['admin:access'])->toBe(['name' => 'admin:access', 'label' => $granted['admin:access']['label'], 'roles' => ['Editors', 'Writers'], 'direct' => false, 'implied' => false])
        ->and($granted['admin:post:update']['roles'])->toBe(['Editors'])
        ->and($granted['admin:post:create']['roles'])->toBe(['Writers']);
});

it('groups the permissions by space and subject, with labels', function (): void {
    $field = permissionsFieldOf($this->manager, $this->userWith($this->editors));

    expect(collect($field['granted'])->pluck('key')->all())->toBe(['admin'])
        ->and(collect($field['granted'][0]['subjects'])->pluck('label')->all())->toBe([__('nova-permissions::tree.access'), 'Posts']);
});

it('marks the permissions a granted one implies', function (): void {
    $granted = grantedByName(permissionsFieldOf($this->manager, $this->userWith($this->editors)));

    expect($granted['admin:post:view'])->toMatchArray(['roles' => [], 'direct' => false, 'implied' => true])
        ->and($granted['admin:post:update']['implied'])->toBeFalse();
});

it('marks the permissions granted to the user directly', function (): void {
    $user = $this->userWith($this->editors);
    $user->givePermissionTo('staff:access', 'admin:post:update');

    $granted = grantedByName(permissionsFieldOf($this->manager, $user));

    expect($granted['staff:access'])->toMatchArray(['roles' => [], 'direct' => true, 'implied' => false])
        ->and($granted['admin:post:update'])->toMatchArray(['roles' => ['Editors'], 'direct' => true]);
});

it('shows nothing granted for a user without roles', function (): void {
    $field = permissionsFieldOf($this->manager, User::factory()->create());

    expect($field['granted'])->toBe([])
        ->and(collect($field['summary'])->pluck('state')->unique()->all())->toBe(['none']);
});

it('summarizes the permissions per space, implied ones included', function (): void {
    $field = permissionsFieldOf($this->manager, $this->userWith($this->editors));
    $admin = collect($field['summary'])->firstWhere('space', 'admin');

    expect(collect($field['summary'])->pluck('state', 'space')->all())->toMatchArray(['admin' => 'partial', 'staff' => 'none', 'customer' => 'none'])
        ->and($admin['grantedNames'])->toEqualCanonicalizing(['admin:access', 'admin:post:update', 'admin:post:view', 'admin:post:viewAny']);
});

it('shows only the summary on the index', function (): void {
    $this->userWith($this->editors);

    $resources = $this->actingAs($this->manager)->getJson('/nova-api/users')->assertOk()->json('resources');
    $fields = collect($resources)->map(fn (array $resource): array => collect($resource['fields'])->firstWhere('attribute', 'permissions'));

    expect($fields->pluck('granted')->unique()->all())->toBe([[]])
        ->and($fields->every(fn (array $field): bool => $field['summary'] !== []))->toBeTrue();
});

it('is not on the forms', function (): void {
    $fields = $this->actingAs($this->manager)->getJson('/nova-api/users/creation-fields?editing=true&editMode=create')->assertOk()->json('fields');

    expect(collect($fields)->pluck('attribute')->all())->not->toContain('permissions');
});

it('looks up the sources with as many queries for many roles as for one', function (): void {
    $lookup = app(PermissionSourceLookup::class);
    $queryCount = function (User $user) use ($lookup): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $lookup->of($user);
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    $oneRole = $this->userWith($this->editors);
    $threeRoles = $this->userWith($this->editors, $this->writers, $this->role('Reviewers', 'admin:post:view'));

    expect($queryCount($threeRoles))->toBe($queryCount($oneRole));
});

it('refuses to sit on a resource of something other than a user', function (): void {
    $post = new Post;
    $post->exists = true;

    Permissions::make('Permissions')->resolve($post);
})->throws(NovaPermissionsException::class, 'shows a user\'s roles or permissions');
