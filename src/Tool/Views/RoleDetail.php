<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Tool\Views;

use Igne\NovaPermissions\Roles\StoredRole;

/**
 * A role opened in the tool: its permissions, the names they imply, how many users hold it, and
 * what the editor may do with it.
 */
final readonly class RoleDetail
{
    /**
     * @param  list<string>  $permissionNames
     * @param  array<string, list<string>>  $impliedBy  per implied name, the granted names that imply it
     * @param  array<string, string>  $ungrantable  per name the editor may not grant, the reason
     */
    public function __construct(
        public StoredRole $role,
        public bool $isAppRole,
        public array $permissionNames,
        public array $impliedBy,
        public int $holderCount,
        public bool $mayEdit,
        public ?string $editDenialReason,
        public bool $mayRename,
        public ?string $renameDenialReason,
        public bool $mayDelete,
        public ?string $deleteDenialReason,
        public array $ungrantable,
    ) {}
}
