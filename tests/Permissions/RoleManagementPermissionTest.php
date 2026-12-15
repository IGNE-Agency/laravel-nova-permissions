<?php

declare(strict_types=1);

use Igne\NovaPermissions\Permissions\ManagePermission;
use Igne\NovaPermissions\Permissions\PermissionServiceProvider;
use Igne\NovaPermissions\Permissions\RoleManagementPermission;
use Igne\NovaPermissions\Tests\Fixtures\Enums\Space;

it('adds the manage permission to every space by default', function (): void {
    expect(permissions()->all())->toContain('admin:manageRoles', 'staff:manageRoles', 'customer:manageRoles');
});

it('adds the manage permission to the configured spaces only', function (): void {
    config()->set('nova-permissions.spaces', [Space::ADMIN]);

    expect(permissions()->all())->toContain('admin:manageRoles')
        ->not->toContain('staff:manageRoles')
        ->not->toContain('customer:manageRoles');
});

it('lists the permission once when its provider registers again', function (): void {
    app()->register(PermissionServiceProvider::class, true);

    expect(array_count_values(config('permissions.subjects'))[RoleManagementPermission::class])->toBe(1);
});

it('builds the manage permission\'s name in a space and with the space placeholder', function (): void {
    expect(app(ManagePermission::class)->name(Space::ADMIN))->toBe('admin:manageRoles')
        ->and(app(ManagePermission::class)->name())->toBe('{space}:manageRoles');
});

it('labels the manage permission', function (): void {
    app()->setLocale('nl');

    expect(RoleManagementPermission::MANAGE->label())->toBe('Rollen beheren')
        ->and(RoleManagementPermission::MANAGE->description())->not->toBe('');
});
