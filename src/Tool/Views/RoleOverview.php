<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Tool\Views;

use Igne\NovaPermissions\Roles\StoredRole;
use Igne\NovaPermissions\Tree\SpaceSummary;

/**
 * A role in the tool's role list: its summary per space and whether the editor may edit it.
 */
final readonly class RoleOverview
{
    /**
     * @param  list<SpaceSummary>  $summary
     */
    public function __construct(
        public StoredRole $role,
        public bool $isAppRole,
        public array $summary,
        public bool $mayEdit,
        public ?string $editDenialReason,
    ) {}
}
