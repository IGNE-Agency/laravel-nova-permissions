<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Actions;

/**
 * A diff of a role's permissions: the names to grant and the names to revoke. Two editors who
 * change different permissions of the same role both keep their change.
 */
final readonly class PermissionChange
{
    /**
     * @param  list<string>  $grant
     * @param  list<string>  $revoke
     */
    public function __construct(
        public array $grant,
        public array $revoke,
    ) {}

    /**
     * The names the role has after the change.
     *
     * @param  list<string>  $currentNames
     * @return list<string>
     */
    public function applyTo(array $currentNames): array
    {
        return array_values(array_diff(array_unique([...$currentNames, ...$this->grant]), $this->revoke));
    }
}
