<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Roles;

/**
 * A role as the role store keeps it: its key, unique within the store, and its name.
 */
final readonly class StoredRole
{
    public function __construct(
        public string $key,
        public string $name,
    ) {}
}
