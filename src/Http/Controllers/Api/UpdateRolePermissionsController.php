<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Http\Controllers\Api;

use Igne\NovaPermissions\Actions\UpdateRolePermissions;
use Igne\NovaPermissions\Http\Requests\UpdateRolePermissionsRequest;
use Igne\NovaPermissions\Http\Resources\RoleDetailResource;
use Igne\NovaPermissions\Tool\Views\RoleViews;
use Illuminate\Http\JsonResponse;

final readonly class UpdateRolePermissionsController
{
    public function __invoke(UpdateRolePermissionsRequest $request, UpdateRolePermissions $updateRolePermissions, RoleViews $roleViews): JsonResponse
    {
        $updateRolePermissions->handle($request->editor(), $request->role(), $request->change());

        return (new RoleDetailResource($roleViews->detail($request->editor(), $request->role())))->response();
    }
}
