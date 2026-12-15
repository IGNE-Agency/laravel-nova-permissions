<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Http\Requests;

use Igne\NovaPermissions\Http\Requests\Concerns\FindsRouteRole;

/**
 * A request about the role in the route.
 */
class RoleRequest extends ToolRequest
{
    use FindsRouteRole;
}
