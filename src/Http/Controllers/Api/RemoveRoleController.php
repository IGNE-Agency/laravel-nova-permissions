<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Http\Controllers\Api;

use Igne\NovaPermissions\Actions\RemoveRole;
use Igne\NovaPermissions\Http\Requests\RoleUserRequest;
use Illuminate\Http\Response;

final readonly class RemoveRoleController
{
    public function __invoke(RoleUserRequest $request, RemoveRole $removeRole): Response
    {
        $removeRole->handle($request->editor(), $request->targetUser(), $request->role());

        return new Response(null, 204);
    }
}
