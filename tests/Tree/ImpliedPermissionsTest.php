<?php

declare(strict_types=1);

use Igne\NovaPermissions\Tree\ImpliedPermissions;

it('maps every name a grant implies to the granted names that imply it', function (): void {
    expect(app(ImpliedPermissions::class)->impliedBy(['admin:post:update']))->toBe([
        'admin:post:viewAny' => ['admin:post:update'],
        'admin:post:view' => ['admin:post:update'],
    ]);
});

it('keeps the scope of the implying name', function (): void {
    expect(app(ImpliedPermissions::class)->impliedBy(['admin:post:update:own']))->toBe([
        'admin:post:viewAny:own' => ['admin:post:update:own'],
        'admin:post:view:own' => ['admin:post:update:own'],
    ]);
});

it('leaves out names that are granted themselves', function (): void {
    expect(app(ImpliedPermissions::class)->impliedBy(['admin:post:update', 'admin:post:view']))->toBe([
        'admin:post:viewAny' => ['admin:post:view', 'admin:post:update'],
    ]);
});

it('implies nothing for no grants', function (): void {
    expect(app(ImpliedPermissions::class)->impliedBy([]))->toBe([]);
});
