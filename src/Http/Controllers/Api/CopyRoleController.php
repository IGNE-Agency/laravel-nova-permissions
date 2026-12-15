<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Http\Controllers\Api;

use Igne\NovaPermissions\Actions\CopyRole;
use Igne\NovaPermissions\Http\Requests\RoleNameRequest;
use Igne\NovaPermissions\Http\Resources\RoleDetailResource;
use Igne\NovaPermissions\Tool\Views\RoleViews;
use Illuminate\Http\JsonResponse;

final readonly class CopyRoleController
{
    public function __invoke(RoleNameRequest $request, CopyRole $copyRole, RoleViews $roleViews): JsonResponse
    {
        $copy = $copyRole->handle($request->editor(), $request->role(), $request->name());

        return (new RoleDetailResource($roleViews->detail($request->editor(), $copy)))->response()->setStatusCode(201);
    }
}
