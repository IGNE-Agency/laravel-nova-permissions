<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Http\Requests;

use Igne\NovaPermissions\Http\Requests\Concerns\FindsRouteRole;

/**
 * One page of the users of the role in the route.
 */
final class RoleUsersRequest extends PageRequest
{
    use FindsRouteRole;
}
