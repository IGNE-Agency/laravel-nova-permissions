<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Tree;

use Igne\Permissions\PermissionRegistry;

/**
 * The names a set of granted names also grants through implied actions, such as update granting
 * view.
 */
final readonly class ImpliedPermissions
{
    public function __construct(private PermissionRegistry $registry) {}

    /**
     * Per implied name that is not granted itself, the granted names that imply it.
     *
     * @param  list<string>  $grantedNames
     * @return array<string, list<string>>
     */
    public function impliedBy(array $grantedNames): array
    {
        $implied = [];

        foreach ($this->registry->allNames() as $name) {
            if (\in_array($name, $grantedNames, true)) {
                continue;
            }

            $implying = array_values(array_intersect($this->registry->namesImplying($name), $grantedNames));

            if ($implying !== []) {
                $implied[$name] = $implying;
            }
        }

        return $implied;
    }
}
