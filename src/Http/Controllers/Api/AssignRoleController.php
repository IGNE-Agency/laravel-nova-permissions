<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Http\Controllers\Api;

use Igne\NovaPermissions\Actions\AssignRole;
use Igne\NovaPermissions\Http\Requests\AssignRoleRequest;
use Illuminate\Http\Response;

final readonly class AssignRoleController
{
    public function __invoke(AssignRoleRequest $request, AssignRole $assignRole): Response
    {
        $assignRole->handle($request->editor(), $request->targetUser(), $request->role());

        return new Response(null, 204);
    }
}
