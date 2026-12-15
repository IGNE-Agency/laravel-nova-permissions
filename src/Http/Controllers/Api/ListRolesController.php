<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Http\Controllers\Api;

use Igne\NovaPermissions\Http\Requests\ToolRequest;
use Igne\NovaPermissions\Http\Resources\RoleOverviewResource;
use Igne\NovaPermissions\Roles\Contracts\RoleStore;
use Igne\NovaPermissions\Roles\StoredRole;
use Igne\NovaPermissions\Rules\RoleEditRule;
use Igne\NovaPermissions\Tool\Views\RoleViews;
use Illuminate\Http\JsonResponse;

final readonly class ListRolesController
{
    public function __invoke(ToolRequest $request, RoleStore $roleStore, RoleViews $roleViews, RoleEditRule $roleEditRule): JsonResponse
    {
        $editor = $request->editor();
        $mayCreate = $roleEditRule->mayCreate($editor);

        return RoleOverviewResource::collection(array_map(
            static fn (StoredRole $role): RoleOverviewResource => new RoleOverviewResource($roleViews->overview($editor, $role)),
            $roleStore->roles(),
        ))->additional(['meta' => [
            'mayCreate' => $mayCreate,
            'createDenialReason' => $mayCreate ? null : $roleEditRule->createDenialReason($editor),
        ]])->response();
    }
}
