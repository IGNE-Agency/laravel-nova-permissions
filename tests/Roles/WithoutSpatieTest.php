<?php

declare(strict_types=1);

use Igne\NovaPermissions\Exceptions\NovaPermissionsException;
use Igne\NovaPermissions\Roles\Contracts\RoleStore;
use Igne\NovaPermissions\Roles\RoleStoreServiceProvider;
use Igne\NovaPermissions\Tests\TestCase;

it('says what to bind when there is no store', function (): void {
    app(RoleStore::class);
})->group(TestCase::WITHOUT_SPATIE)->throws(NovaPermissionsException::class, 'register spatie/laravel-permission, or bind the app\'s own role store');

it('uses the app\'s own store without spatie', function (): void {
    $appStore = Mockery::mock(RoleStore::class);
    app()->forgetInstance(RoleStore::class);
    app()->offsetUnset(RoleStore::class);
    app()->bind(RoleStore::class, static fn (): RoleStore => $appStore);

    $this->rebootProvider(RoleStoreServiceProvider::class);

    expect(app(RoleStore::class))->toBe($appStore);
})->group(TestCase::WITHOUT_SPATIE);
