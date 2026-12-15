<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Http\Controllers\Web;

use Inertia\Response;

final readonly class ShowToolController
{
    public function __invoke(): Response
    {
        return inertia('NovaPermissions');
    }
}
