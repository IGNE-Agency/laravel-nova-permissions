<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Http\Controllers\Api;

use Igne\NovaPermissions\Http\Requests\PageRequest;
use Igne\NovaPermissions\Http\Resources\PageMeta;
use Igne\NovaPermissions\Users\UserDirectory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;

final readonly class SearchUsersController
{
    public function __invoke(PageRequest $request, UserDirectory $userDirectory): JsonResponse
    {
        $page = $userDirectory->search($request->search(), $request->pageNumber(), $request->pageSize());

        return new JsonResponse([
            'data' => array_map(static fn (Model $user): array => [
                'key' => $userDirectory->key($user),
                'title' => $userDirectory->title($user),
            ], $page->items()),
            'meta' => PageMeta::of($page),
        ]);
    }
}
