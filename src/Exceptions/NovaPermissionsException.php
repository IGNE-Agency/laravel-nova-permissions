<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Exceptions;

use Igne\NovaPermissions\Roles\Contracts\RoleStore;
use LogicException;

/**
 * A developer error in how the package is installed or configured. Never a runtime condition to
 * recover from: fix the binding or the config.
 */
final class NovaPermissionsException extends LogicException
{
    public static function missingRoleStore(): self
    {
        return new self(\sprintf(
            'Managing roles needs a binding for [%s]: register spatie/laravel-permission, or bind the app\'s own role store in a service provider.',
            RoleStore::class,
        ));
    }

    public static function invalidConfig(string $key, string $detail): self
    {
        return new self(\sprintf('Invalid config [%s]: %s.', $key, $detail));
    }

    public static function userWithoutRoles(string $userClass): self
    {
        return new self(\sprintf(
            'The user model [%s] cannot hold roles: use spatie\'s HasRoles trait on it.',
            $userClass,
        ));
    }

    public static function fieldOnNonUser(string $fieldClass, string $modelClass): self
    {
        return new self(\sprintf(
            'The field [%s] shows a user\'s roles or permissions, but its resource is a [%s]: add it to the user resource.',
            $fieldClass,
            $modelClass,
        ));
    }
}
