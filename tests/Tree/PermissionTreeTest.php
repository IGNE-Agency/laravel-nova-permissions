<?php

declare(strict_types=1);

use Igne\NovaPermissions\Permissions\RoleManagementPermission;
use Igne\NovaPermissions\Tests\Fixtures\Post;
use Igne\NovaPermissions\Tree\PermissionTree;
use Igne\NovaPermissions\Tree\TreePermission;
use Igne\NovaPermissions\Tree\TreeSpace;
use Igne\NovaPermissions\Tree\TreeSubject;

it('groups every name by space and subject, leaving out an empty space', function (): void {
    $spaces = app(PermissionTree::class)->spaces();

    expect(array_map(static fn (TreeSpace $space): string => $space->key, $spaces))->toBe(['admin', 'staff', 'customer'])
        ->and(array_map(static fn (TreeSubject $subject): string => $subject->key, $spaces[0]->subjects))
        ->toBe(['access', RoleManagementPermission::class.'::MANAGE', Post::class]);
});

it('holds exactly the names laravel-permissions lists', function (): void {
    $names = app(PermissionTree::class)->names();

    expect($names)->toHaveCount(count(permissions()->all()))
        ->and(array_diff(permissions()->all(), $names))->toBe([]);
});

it('labels spaces, subjects, actions and scopes', function (): void {
    $admin = app(PermissionTree::class)->spaces()[0];
    [$access, $manage, $post] = $admin->subjects;
    $labels = array_map(static fn (TreePermission $permission): string => $permission->label, $post->permissions);

    expect($admin->label)->toBe('Admin')
        ->and($access->permissions[0])->toEqual(new TreePermission('admin:access', 'Access', null, null))
        ->and($post->label)->toBe('Posts')
        ->and($post->description)->toBe('The blog posts.')
        ->and($labels)->toContain('Update', 'Update (Only own)', 'Create')
        ->and($post->permissions[0])->toEqual(new TreePermission('admin:post:viewAny', 'View Any', 'viewAny', null))
        ->and($manage->label)->toBe('Manage roles')
        ->and($manage->permissions)->toEqual([new TreePermission('admin:manageRoles', 'Manage roles', null, null)]);
});

it('puts a scoped name right after its plain name', function (): void {
    $post = app(PermissionTree::class)->spaces()[0]->subjects[2];

    expect(array_slice($post->names(), 0, 3))->toBe(['admin:post:viewAny', 'admin:post:viewAny:own', 'admin:post:viewAny:related'])
        ->and($post->permissions[1]->scope)->toBe('own');
});
