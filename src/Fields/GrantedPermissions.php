<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Fields;

use Igne\NovaPermissions\Tree\PermissionTree;
use Igne\NovaPermissions\Tree\TreePermission;
use Igne\NovaPermissions\Tree\TreeSpace;
use Igne\NovaPermissions\Tree\TreeSubject;
use Igne\NovaPermissions\Users\PermissionSources;

/**
 * The permissions a user holds, grouped space → subject in the order of the permission tree, each
 * with its label and where it comes from. Spaces and subjects the user holds nothing of are left
 * out.
 */
final readonly class GrantedPermissions
{
    public function __construct(private PermissionTree $tree) {}

    /**
     * @return list<array{key: string, label: string, subjects: list<array{key: string, label: string, permissions: list<array{name: string, label: string, roles: list<string>, direct: bool, implied: bool}>}>}>
     */
    public function group(PermissionSources $sources): array
    {
        $effectiveNames = $sources->effectiveNames();
        $spaces = [];

        foreach ($this->tree->spaces() as $space) {
            $subjects = $this->subjects($space, $sources, $effectiveNames);

            if ($subjects !== []) {
                $spaces[] = ['key' => $space->key, 'label' => $space->label, 'subjects' => $subjects];
            }
        }

        return $spaces;
    }

    /**
     * @param  list<string>  $effectiveNames
     * @return list<array{key: string, label: string, permissions: list<array{name: string, label: string, roles: list<string>, direct: bool, implied: bool}>}>
     */
    private function subjects(TreeSpace $space, PermissionSources $sources, array $effectiveNames): array
    {
        $subjects = [];

        foreach ($space->subjects as $subject) {
            $permissions = $this->permissions($subject, $sources, $effectiveNames);

            if ($permissions !== []) {
                $subjects[] = ['key' => $subject->key, 'label' => $subject->label, 'permissions' => $permissions];
            }
        }

        return $subjects;
    }

    /**
     * @param  list<string>  $effectiveNames
     * @return list<array{name: string, label: string, roles: list<string>, direct: bool, implied: bool}>
     */
    private function permissions(TreeSubject $subject, PermissionSources $sources, array $effectiveNames): array
    {
        return array_values(array_map(
            static fn (TreePermission $permission): array => [
                'name' => $permission->name,
                'label' => $permission->label,
                'roles' => $sources->rolesGranting($permission->name),
                'direct' => $sources->isDirect($permission->name),
                'implied' => $sources->isImplied($permission->name),
            ],
            array_filter($subject->permissions, static fn (TreePermission $permission): bool => \in_array($permission->name, $effectiveNames, true)),
        ));
    }
}
