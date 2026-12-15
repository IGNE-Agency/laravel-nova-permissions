<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Http\Requests;

use Igne\NovaPermissions\Users\UserDirectory;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Database\Eloquent\Model;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A request about the role and the user in the route.
 */
final class RoleUserRequest extends RoleRequest
{
    public function targetUser(): Authorizable&Model
    {
        $key = $this->route('user');

        return (\is_string($key) ? $this->container->make(UserDirectory::class)->find($key) : null)
            ?? throw new NotFoundHttpException;
    }
}
