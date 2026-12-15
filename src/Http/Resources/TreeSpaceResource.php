<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Http\Resources;

use Igne\NovaPermissions\Tree\TreePermission;
use Igne\NovaPermissions\Tree\TreeSpace;
use Igne\NovaPermissions\Tree\TreeSubject;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One space of the permission tree, with its subjects and their permissions.
 */
final class TreeSpaceResource extends JsonResource
{
    public function __construct(private readonly TreeSpace $treeSpace)
    {
        parent::__construct($treeSpace);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'key' => $this->treeSpace->key,
            'label' => $this->treeSpace->label,
            'subjects' => array_map(static fn (TreeSubject $subject): array => [
                'key' => $subject->key,
                'label' => $subject->label,
                'description' => $subject->description,
                'permissions' => array_map(static fn (TreePermission $permission): array => [
                    'name' => $permission->name,
                    'label' => $permission->label,
                    'action' => $permission->action,
                    'scope' => $permission->scope,
                ], $subject->permissions),
            ], $this->treeSpace->subjects),
        ];
    }
}
