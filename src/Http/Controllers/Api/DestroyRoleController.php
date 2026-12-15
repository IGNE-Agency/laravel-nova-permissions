<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Http\Controllers\Api;

use Igne\NovaPermissions\Actions\DeleteRole;
use Igne\NovaPermissions\Http\Requests\RoleRequest;
use Illuminate\Http\Response;

final readonly class DestroyRoleController
{
    public function __invoke(RoleRequest $request, DeleteRole $deleteRole): Response
    {
        $deleteRole->handle($request->editor(), $request->role());

        return new Response(null, 204);
    }
}
