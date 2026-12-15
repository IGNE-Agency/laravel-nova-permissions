<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Tree;

/**
 * One space of the tree, or the names without a space, with its subjects.
 */
final readonly class TreeSpace
{
    /**
     * The key of the names without a space.
     */
    public const string NONE = 'none';

    /**
     * @param  list<TreeSubject>  $subjects
     */
    public function __construct(
        public string $key,
        public string $label,
        public array $subjects,
    ) {}

    /**
     * @return list<string>
     */
    public function names(): array
    {
        return array_merge(...array_map(static fn (TreeSubject $subject): array => $subject->names(), $this->subjects));
    }
}
