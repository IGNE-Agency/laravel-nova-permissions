<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Http\Controllers\Api;

use Igne\NovaPermissions\Http\Requests\RoleRequest;
use Igne\NovaPermissions\Http\Resources\RoleDetailResource;
use Igne\NovaPermissions\Tool\Views\RoleViews;
use Illuminate\Http\JsonResponse;

final readonly class ShowRoleController
{
    public function __invoke(RoleRequest $request, RoleViews $roleViews): JsonResponse
    {
        return (new RoleDetailResource($roleViews->detail($request->editor(), $request->role())))->response();
    }
}
