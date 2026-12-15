<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Tests\Fixtures\Enums;

/**
 * The roles the fixture app relies on itself.
 */
enum Role: string
{
    case ADMIN = 'admin';
    case EDITOR = 'editor';
}
