<?php

declare(strict_types=1);

use Igne\NovaPermissions\Permissions\ManagePermission;
use Igne\NovaPermissions\Roles\AppRoles;
use Igne\NovaPermissions\Roles\Contracts\RoleStore;
use Igne\NovaPermissions\Roles\StoredRole;
use Igne\NovaPermissions\Rules\RoleEditRule;
use Igne\NovaPermissions\Tests\Fixtures\Enums\Role;
use Igne\NovaPermissions\Tests\Fixtures\Enums\Space;
use Igne\NovaPermissions\Tests\Fixtures\Post;
use Igne\NovaPermissions\Tests\Fixtures\Rules\EditAnyRoleRule;
use Igne\NovaPermissions\Tests\Fixtures\User;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

beforeEach(function (): void {
    $this->seedPermissions();
    $this->managers = $this->managerRole();
    $this->editors = $this->role('Editors', permission()->in(Space::ADMIN)->update(Post::class));
    $this->manager = $this->userWith($this->managers);
    $this->colleague = $this->userWith();
    $this->outsider = User::factory()->create();
    $this->rule = app(RoleEditRule::class);
});

describe('mayCreate', function (): void {
    it('lets a user with the manage permission create roles', function (): void {
        expect($this->rule->mayCreate($this->manager))->toBeTrue();
    });

    it('denies a user without the manage permission', function (): void {
        expect($this->rule->mayCreate($this->outsider))->toBeFalse()
            ->and($this->rule->createDenialReason($this->outsider))->toBe('You may not manage roles.');
    });
});

describe('mayEdit', function (): void {
    it('lets a manager edit a role they do not hold', function (): void {
        expect($this->rule->mayEdit($this->manager, $this->editors))->toBeTrue();
    });

    it('stops a manager from editing a role they hold', function (): void {
        expect($this->rule->mayEdit($this->manager, $this->managers))->toBeFalse()
            ->and($this->rule->editDenialReason($this->manager, $this->managers))->toStartWith('You hold this role yourself');
    });

    it('denies a user without the manage permission', function (): void {
        expect($this->rule->mayEdit($this->outsider, $this->editors))->toBeFalse()
            ->and($this->rule->editDenialReason($this->outsider, $this->editors))->toBe('You may not manage roles.');
    });

    it('is not bypassed by a Gate::before that lets a super admin through everything', function (): void {
        Gate::before(static fn (): bool => true);

        expect($this->rule->mayEdit($this->manager, $this->managers))->toBeFalse();
    });
});

describe('mayGrant', function (): void {
    it('lets a manager grant every permission by default', function (): void {
        expect($this->rule->mayGrant($this->manager, $this->editors, permission()->in(Space::STAFF)->access()))->toBeTrue()
            ->and($this->rule->grantDenialReason($this->manager, $this->editors, permission()->in(Space::STAFF)->access()))->toBe('You may not grant this permission.');
    });
});

describe('mayAssign', function (): void {
    it('lets a manager give a colleague a role they may edit', function (): void {
        expect($this->rule->mayAssign($this->manager, $this->colleague, $this->editors))->toBeTrue();
    });

    it('stops a manager from changing their own roles', function (): void {
        expect($this->rule->mayAssign($this->manager, $this->manager, $this->editors))->toBeFalse()
            ->and($this->rule->assignDenialReason($this->manager, $this->manager, $this->editors))->toStartWith('You cannot change your own roles');
    });

    it('stops a manager from assigning a role they hold', function (): void {
        expect($this->rule->mayAssign($this->manager, $this->colleague, $this->managers))->toBeFalse()
            ->and($this->rule->assignDenialReason($this->manager, $this->colleague, $this->managers))->toStartWith('You hold this role yourself');
    });

    it('denies a user without the manage permission', function (): void {
        expect($this->rule->mayAssign($this->outsider, $this->colleague, $this->editors))->toBeFalse()
            ->and($this->rule->assignDenialReason($this->outsider, $this->colleague, $this->editors))->toBe('You may not manage roles.');
    });
});

describe('mayRename and mayDelete', function (): void {
    it('lets a manager rename and delete a custom role they may edit', function (): void {
        expect($this->rule->mayRename($this->manager, $this->editors))->toBeTrue()
            ->and($this->rule->mayDelete($this->manager, $this->editors))->toBeTrue();
    });

    it('never renames or deletes an app role', function (): void {
        config()->set('nova-permissions.app_roles', Role::class);
        $appRole = $this->role(Role::EDITOR->value);

        expect($this->rule->mayEdit($this->manager, $appRole))->toBeTrue()
            ->and($this->rule->mayRename($this->manager, $appRole))->toBeFalse()
            ->and($this->rule->renameDenialReason($this->manager, $appRole))->toBe('The app relies on this role, so it cannot be renamed.')
            ->and($this->rule->mayDelete($this->manager, $appRole))->toBeFalse()
            ->and($this->rule->deleteDenialReason($this->manager, $appRole))->toBe('The app relies on this role, so it cannot be deleted.');
    });

    it('does not rename or delete a role the editor holds', function (): void {
        expect($this->rule->mayRename($this->manager, $this->managers))->toBeFalse()
            ->and($this->rule->renameDenialReason($this->manager, $this->managers))->toStartWith('You hold this role yourself')
            ->and($this->rule->mayDelete($this->manager, $this->managers))->toBeFalse()
            ->and($this->rule->deleteDenialReason($this->manager, $this->managers))->toStartWith('You hold this role yourself');
    });
});

it('explains every denial in Dutch', function (): void {
    app()->setLocale('nl');
    config()->set('nova-permissions.app_roles', Role::class);
    $appRole = $this->role(Role::ADMIN->value);

    expect($this->rule->createDenialReason($this->outsider))->toBe('Je mag geen rollen beheren.')
        ->and($this->rule->editDenialReason($this->manager, $this->managers))->toStartWith('Je hebt deze rol zelf')
        ->and($this->rule->grantDenialReason($this->manager, $this->editors, 'x'))->toBe('Je mag dit recht niet toekennen.')
        ->and($this->rule->assignDenialReason($this->manager, $this->manager, $this->editors))->toStartWith('Je kunt je eigen rollen niet wijzigen')
        ->and($this->rule->renameDenialReason($this->manager, $appRole))->toStartWith('De app is afhankelijk van deze rol')
        ->and($this->rule->deleteDenialReason($this->manager, $appRole))->toStartWith('De app is afhankelijk van deze rol');
});

it('falls back to a general reason when a subclass denies for its own reason', function (): void {
    $rule = new class(app(RoleStore::class), app(AppRoles::class), app(ManagePermission::class)) extends RoleEditRule
    {
        public function mayEdit(Authorizable&Model $editor, StoredRole $role): bool
        {
            return false;
        }
    };

    expect($rule->editDenialReason($this->manager, $this->editors))->toBe('You may not change this role.')
        ->and($rule->createDenialReason($this->manager))->toBe('You may not create roles.')
        ->and($rule->renameDenialReason($this->manager, $this->editors))->toBe('You may not change this role.');
});

it('uses the app\'s own rule bound in the container', function (): void {
    app()->bind(RoleEditRule::class, EditAnyRoleRule::class);
    $rule = app(RoleEditRule::class);

    expect($rule)->toBeInstanceOf(EditAnyRoleRule::class)
        ->and($rule->mayEdit($this->manager, $this->managers))->toBeTrue()
        ->and($rule->mayRename($this->manager, $this->managers))->toBeTrue()
        ->and($rule->mayAssign($this->manager, $this->manager, $this->managers))->toBeFalse()
        ->and($rule->mayGrant($this->manager, $this->editors, app(ManagePermission::class)->name(Space::ADMIN)))->toBeFalse();
});
