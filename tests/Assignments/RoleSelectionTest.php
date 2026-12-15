<?php

declare(strict_types=1);

use Igne\NovaPermissions\Assignments\RoleSelection;
use Igne\NovaPermissions\Roles\StoredRole;
use Igne\NovaPermissions\Tests\Fixtures\User;

it('splits a selection into the roles to add and to take away', function (): void {
    $editors = new StoredRole('1', 'Editors');
    $writers = new StoredRole('2', 'Writers');
    $reviewers = new StoredRole('3', 'Reviewers');

    $selection = RoleSelection::of(new User, [$editors, $writers], [$writers, $reviewers]);

    expect($selection->added)->toBe([$reviewers])
        ->and($selection->removed)->toBe([$editors])
        ->and($selection->resulting)->toBe([$writers, $reviewers])
        ->and($selection->changed())->toBe([$editors, $reviewers]);
});

it('changes nothing when the selection equals the current roles', function (): void {
    $editors = new StoredRole('1', 'Editors');

    expect(RoleSelection::of(new User, [$editors], [$editors])->changed())->toBe([]);
});
