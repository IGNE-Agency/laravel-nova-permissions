<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Tests\Fixtures;

use Igne\Permissions\Concerns\HasPermissionKey;
use Igne\Permissions\Contracts\HasLabel;
use Igne\Permissions\Contracts\PermissionSubject;
use Igne\Permissions\Contracts\UsesActions;
use Igne\Permissions\Contracts\UsesScopes;
use Igne\Permissions\Contracts\UsesSpaces;
use Illuminate\Database\Eloquent\Model;

/**
 * A permission subject with the default actions and scopes in every space.
 */
final class Post extends Model implements HasLabel, PermissionSubject, UsesActions, UsesScopes, UsesSpaces
{
    use HasPermissionKey;

    public function label(): string
    {
        return 'Posts';
    }

    public function description(): string
    {
        return 'The blog posts.';
    }
}
