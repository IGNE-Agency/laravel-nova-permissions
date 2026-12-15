<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Tree;

/**
 * One subject in one space of the tree, with its permissions.
 */
final readonly class TreeSubject
{
    /**
     * @param  list<TreePermission>  $permissions
     */
    public function __construct(
        public string $key,
        public string $label,
        public string $description,
        public array $permissions,
    ) {}

    /**
     * @return list<string>
     */
    public function names(): array
    {
        return array_map(static fn (TreePermission $permission): string => $permission->name, $this->permissions);
    }
}
