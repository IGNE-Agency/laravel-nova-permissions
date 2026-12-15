<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Tree;

/**
 * How much of one space a set of names covers: all of it, part of it or none of it.
 */
final readonly class SpaceSummary
{
    public const string FULL = 'full';

    public const string PARTIAL = 'partial';

    public const string NONE = 'none';

    /**
     * @param  list<string>  $grantedNames  the names of the space in the set
     */
    public function __construct(
        public string $space,
        public string $label,
        public string $state,
        public array $grantedNames,
        public int $total,
    ) {}
}
