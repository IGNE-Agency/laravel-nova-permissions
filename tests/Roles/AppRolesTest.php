<?php

declare(strict_types=1);

use Igne\NovaPermissions\Exceptions\NovaPermissionsException;
use Igne\NovaPermissions\Roles\AppRoles;
use Igne\NovaPermissions\Roles\StoredRole;
use Igne\NovaPermissions\Tests\Fixtures\Enums\Role;

it('marks the roles of the app\'s role enum as app roles', function (): void {
    config()->set('nova-permissions.app_roles', Role::class);

    expect(app(AppRoles::class)->isAppRole(new StoredRole('1', 'admin')))->toBeTrue()
        ->and(app(AppRoles::class)->isAppRole(new StoredRole('2', 'Finance')))->toBeFalse();
});

it('makes every role custom without a role enum', function (): void {
    expect(app(AppRoles::class)->isAppRole(new StoredRole('1', 'admin')))->toBeFalse();
});

it('fails on a role enum that is not a backed enum', function (): void {
    config()->set('nova-permissions.app_roles', stdClass::class);

    app(AppRoles::class)->isAppRole(new StoredRole('1', 'admin'));
})->throws(NovaPermissionsException::class);
