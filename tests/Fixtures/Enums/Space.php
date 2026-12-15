<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Tests\Fixtures\Enums;

use Igne\Permissions\Contracts\HasExclusiveAccess;
use Igne\Permissions\Contracts\HasLabel;
use Igne\Permissions\Contracts\SpaceEnum;

/**
 * The fixture app's spaces: the admin panel, and a staff and a customer portal
 * that no user may combine.
 */
enum Space: string implements HasExclusiveAccess, HasLabel, SpaceEnum
{
    case ADMIN = 'admin';
    case STAFF = 'staff';
    case CUSTOMER = 'customer';

    public function spacePrefix(): string
    {
        return $this->value;
    }

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function description(): string
    {
        return '';
    }

    /**
     * @return list<SpaceEnum>
     */
    public static function exclusiveAccessSpaces(): array
    {
        return [self::STAFF, self::CUSTOMER];
    }
}
