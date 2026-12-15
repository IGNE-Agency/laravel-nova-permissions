<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Http\Controllers\Api;

use Igne\NovaPermissions\Http\Requests\ToolRequest;
use Igne\NovaPermissions\Http\Resources\TreeSpaceResource;
use Igne\NovaPermissions\Tree\PermissionTree;
use Igne\NovaPermissions\Tree\TreeSpace;
use Illuminate\Http\JsonResponse;

final readonly class ShowTreeController
{
    public function __invoke(ToolRequest $request, PermissionTree $permissionTree): JsonResponse
    {
        return TreeSpaceResource::collection(array_map(
            static fn (TreeSpace $space): TreeSpaceResource => new TreeSpaceResource($space),
            $permissionTree->spaces(),
        ))->response();
    }
}
