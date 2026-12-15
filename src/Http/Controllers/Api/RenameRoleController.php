<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Http\Controllers\Api;

use Igne\NovaPermissions\Actions\RenameRole;
use Igne\NovaPermissions\Http\Requests\RenameRoleRequest;
use Igne\NovaPermissions\Http\Resources\RoleDetailResource;
use Igne\NovaPermissions\Tool\Views\RoleViews;
use Illuminate\Http\JsonResponse;

final readonly class RenameRoleController
{
    public function __invoke(RenameRoleRequest $request, RenameRole $renameRole, RoleViews $roleViews): JsonResponse
    {
        $role = $renameRole->handle($request->editor(), $request->role(), $request->name());

        return (new RoleDetailResource($roleViews->detail($request->editor(), $role)))->response();
    }
}
