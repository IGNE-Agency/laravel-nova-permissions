<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Tool\Views;

/**
 * A user that holds a role, and whether the editor may take the role away from them.
 */
final readonly class RoleHolder
{
    public function __construct(
        public string $key,
        public string $title,
        public bool $mayRemove,
        public ?string $removeDenialReason,
    ) {}
}
