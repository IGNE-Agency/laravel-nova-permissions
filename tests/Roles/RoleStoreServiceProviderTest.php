<?php

declare(strict_types=1);

use Igne\NovaPermissions\Roles\Contracts\RoleStore;
use Igne\NovaPermissions\Roles\RoleStoreServiceProvider;
use Igne\NovaPermissions\Roles\SpatieRoleStore;

it('binds the spatie store when spatie is registered', function (): void {
    expect(app(RoleStore::class))->toBeInstanceOf(SpatieRoleStore::class);
});

it('keeps a store the app bound itself', function (): void {
    $appStore = Mockery::mock(RoleStore::class);
    app()->bind(RoleStore::class, static fn (): RoleStore => $appStore);

    $this->rebootProvider(RoleStoreServiceProvider::class);

    expect(app(RoleStore::class))->toBe($appStore);
});
