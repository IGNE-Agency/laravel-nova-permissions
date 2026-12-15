<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Tree;

/**
 * One permission name in the tree, with its label: the action, the action and its scope, or the
 * subject itself for a subject without actions.
 */
final readonly class TreePermission
{
    public function __construct(
        public string $name,
        public string $label,
        public ?string $action,
        public ?string $scope,
    ) {}
}
