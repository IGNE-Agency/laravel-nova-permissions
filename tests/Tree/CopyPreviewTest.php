<?php

declare(strict_types=1);

use Igne\NovaPermissions\Rules\RoleEditRule;
use Igne\NovaPermissions\Tests\Fixtures\Rules\EditAnyRoleRule;
use Igne\NovaPermissions\Tree\CopyPreview;

beforeEach(function (): void {
    $this->seedPermissions();
    $this->managers = $this->managerRole();
    $this->manager = $this->userWith($this->managers);
});

it('copies every permission under the default rule', function (): void {
    expect(app(CopyPreview::class)->ungrantable($this->manager, $this->managers))->toBe([]);
});

it('lists the permissions the editor may not grant', function (): void {
    app()->bind(RoleEditRule::class, EditAnyRoleRule::class);

    expect(app(CopyPreview::class)->ungrantable($this->manager, $this->managers))->toBe(['admin:manageRoles']);
});
