<?php

declare(strict_types=1);

use Igne\NovaPermissions\Tests\Fixtures\Enums\Space;
use Igne\NovaPermissions\Tests\Fixtures\User;
use Igne\NovaPermissions\Tool\PermissionsTool;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Nova;

beforeEach(function (): void {
    $this->seedPermissions();
});

it('sends guests to the login page and refuses them the API', function (): void {
    Route::get('/login', static fn (): string => 'login')->name('login');

    $this->get('/nova/nova-permissions')->assertRedirect('/nova/login');
    $this->getJson('/nova-vendor/nova-permissions/roles')->assertUnauthorized();
});

it('refuses users who may not open Nova', function (): void {
    Gate::define('viewNova', static fn (): bool => false);
    $manager = $this->userWith($this->managerRole());

    $this->actingAs($manager)->get('/nova/nova-permissions')->assertForbidden();
    $this->actingAs($manager)->getJson('/nova-vendor/nova-permissions/roles')->assertForbidden();
});

it('refuses users without the manage permission', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/nova/nova-permissions')->assertForbidden();
    $this->actingAs($user)->getJson('/nova-vendor/nova-permissions/roles')->assertForbidden();
});

it('serves the tool page to a manager', function (): void {
    $this->actingAs($this->userWith($this->managerRole()))
        ->get('/nova/nova-permissions')
        ->assertOk()
        ->assertInertia(static fn ($page) => $page->component('NovaPermissions', false));
});

it('refuses the manage permission in a space outside the configured spaces', function (): void {
    config()->set('nova-permissions.spaces', [Space::STAFF]);
    $this->seedPermissions();
    $staffManagers = $this->role('Staff managers', 'staff:access', 'staff:manageRoles');
    $adminOnly = $this->role('Admins', 'admin:access');

    $this->actingAs($this->userWith($staffManagers))->getJson('/nova-vendor/nova-permissions/roles')->assertOk();
    $this->actingAs($this->userWith($adminOnly))->getJson('/nova-vendor/nova-permissions/roles')->assertForbidden();
});

it('shows the menu section and the menu item to managers only', function (): void {
    $manager = $this->userWith($this->managerRole());
    $request = NovaRequest::create('/nova');
    $request->setUserResolver(static fn (): User => $manager);

    $section = (new PermissionsTool)->menu($request);
    $item = PermissionsTool::menuItem();

    expect($section->jsonSerialize())->toMatchArray(['name' => 'Roles and permissions', 'path' => Nova::url('/nova-permissions')])
        ->and($item->authorizedToSee($request))->toBeTrue()
        ->and((new PermissionsTool)->authorize($request))->toBeTrue();

    $request->setUserResolver(static fn (): User => User::factory()->create());

    expect($item->authorizedToSee($request))->toBeFalse()
        ->and((new PermissionsTool)->authorize($request))->toBeFalse();
});
