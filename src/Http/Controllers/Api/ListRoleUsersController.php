<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Http\Controllers\Api;

use Igne\NovaPermissions\Http\Requests\RoleUsersRequest;
use Igne\NovaPermissions\Http\Resources\PageMeta;
use Igne\NovaPermissions\Http\Resources\RoleHolderResource;
use Igne\NovaPermissions\Roles\Contracts\RoleStore;
use Igne\NovaPermissions\Tool\Views\RoleViews;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;

final readonly class ListRoleUsersController
{
    public function __invoke(RoleUsersRequest $request, RoleStore $roleStore, RoleViews $roleViews): JsonResponse
    {
        $role = $request->role();
        $page = $roleStore->holders($role, $request->search(), $request->pageNumber(), $request->pageSize());

        return RoleHolderResource::collection(array_map(
            static fn (Authorizable&Model $user): RoleHolderResource => new RoleHolderResource($roleViews->holder($request->editor(), $role, $user)),
            $page->items(),
        ))->additional(['meta' => PageMeta::of($page)])->response();
    }
}
