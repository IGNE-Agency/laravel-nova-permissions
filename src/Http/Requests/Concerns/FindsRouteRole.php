<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Http\Requests\Concerns;

use Igne\NovaPermissions\Roles\Contracts\RoleStore;
use Igne\NovaPermissions\Roles\StoredRole;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The role in the route, from the role store; a key it does not know is a 404.
 */
trait FindsRouteRole
{
    public function role(): StoredRole
    {
        $key = $this->route('role');

        return (\is_string($key) ? $this->container->make(RoleStore::class)->find($key) : null)
            ?? throw new NotFoundHttpException;
    }
}
