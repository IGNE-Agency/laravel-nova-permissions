<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Tool\Http\Middleware;

use Closure;
use Igne\NovaPermissions\Tool\PermissionsTool;
use Illuminate\Http\Request;
use Laravel\Nova\Nova;
use Laravel\Nova\Tool;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets a request through to the tool's routes when the app registered the tool and the user may
 * see it.
 */
final class Authorize
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $tool = collect(Nova::registeredTools())->first(static fn (Tool $tool): bool => $tool instanceof PermissionsTool);

        if ($tool === null) {
            abort(404);
        }

        if (! $tool->authorize($request)) {
            abort(403);
        }

        return $next($request);
    }
}
