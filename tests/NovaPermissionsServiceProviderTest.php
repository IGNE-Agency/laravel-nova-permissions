<?php

declare(strict_types=1);

use Igne\NovaPermissions\PackageServiceProvider;
use Igne\NovaPermissions\Permissions\PermissionServiceProvider;
use Igne\NovaPermissions\Roles\RoleStoreServiceProvider;
use Igne\NovaPermissions\Rules\RuleServiceProvider;
use Igne\NovaPermissions\Tests\Fixtures\User;
use Igne\NovaPermissions\Tool\ToolServiceProvider;

it('registers the package\'s providers', function (string $provider): void {
    expect(app()->getProvider($provider))->toBeInstanceOf($provider);
})->with([
    PackageServiceProvider::class,
    PermissionServiceProvider::class,
    RoleStoreServiceProvider::class,
    RuleServiceProvider::class,
    ToolServiceProvider::class,
]);

it('merges the package config', function (): void {
    expect(config('nova-permissions.guard'))->toBeNull()
        ->and(config('nova-permissions.users.title'))->toBe('name')
        ->and(config('nova-permissions.users.search'))->toBe(['name', 'email']);
});

it('loads the package translations', function (string $locale, string $title): void {
    app()->setLocale($locale);

    expect(__('nova-permissions::menu.title'))->toBe($title);
})->with([
    ['en', 'Roles and permissions'],
    ['nl', 'Rollen en rechten'],
]);

it('serves Nova with the package installed', function (): void {
    $this->actingAs(User::factory()->create())
        ->get('/nova/dashboards/main')
        ->assertOk();
});
