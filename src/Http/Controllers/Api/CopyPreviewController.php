<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Http\Controllers\Api;

use Igne\NovaPermissions\Http\Requests\RoleRequest;
use Igne\NovaPermissions\Tree\CopyPreview;
use Illuminate\Http\JsonResponse;

final readonly class CopyPreviewController
{
    public function __invoke(RoleRequest $request, CopyPreview $copyPreview): JsonResponse
    {
        return new JsonResponse(['data' => [
            'ungrantable' => $copyPreview->ungrantable($request->editor(), $request->role()),
        ]]);
    }
}
