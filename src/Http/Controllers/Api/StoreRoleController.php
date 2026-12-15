<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Http\Controllers\Api;

use Igne\NovaPermissions\Actions\CreateRole;
use Igne\NovaPermissions\Http\Requests\RoleNameRequest;
use Igne\NovaPermissions\Http\Resources\RoleDetailResource;
use Igne\NovaPermissions\Tool\Views\RoleViews;
use Illuminate\Http\JsonResponse;

final readonly class StoreRoleController
{
    public function __invoke(RoleNameRequest $request, CreateRole $createRole, RoleViews $roleViews): JsonResponse
    {
        $role = $createRole->handle($request->editor(), $request->name());

        return (new RoleDetailResource($roleViews->detail($request->editor(), $role)))->response()->setStatusCode(201);
    }
}
