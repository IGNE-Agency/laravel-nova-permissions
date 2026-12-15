<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Tree;

/**
 * Per space of the tree, whether a set of names covers all of it, part of it or none of it.
 */
final readonly class RoleSummary
{
    public function __construct(private PermissionTree $tree) {}

    /**
     * @param  list<string>  $grantedNames
     * @return list<SpaceSummary>
     */
    public function summarize(array $grantedNames): array
    {
        return array_map(
            static fn (TreeSpace $space): SpaceSummary => self::summary($space, $grantedNames),
            $this->tree->spaces(),
        );
    }

    /**
     * @param  list<string>  $grantedNames
     */
    private static function summary(TreeSpace $space, array $grantedNames): SpaceSummary
    {
        $names = $space->names();
        $granted = array_values(array_intersect($names, $grantedNames));

        $state = match (\count($granted)) {
            0 => SpaceSummary::NONE,
            \count($names) => SpaceSummary::FULL,
            default => SpaceSummary::PARTIAL,
        };

        return new SpaceSummary($space->key, $space->label, $state, $granted, \count($names));
    }
}
