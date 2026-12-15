<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Tool;

use Igne\NovaPermissions\Permissions\ManagePermission;
use Illuminate\Http\Request;
use Laravel\Nova\Menu\MenuItem;
use Laravel\Nova\Menu\MenuSection;
use Laravel\Nova\Tool;

/**
 * The role management tool. Only users with the manage permission in one of their spaces see it
 * and reach its routes.
 */
final class PermissionsTool extends Tool
{
    public const string PATH = '/nova-permissions';

    public function __construct()
    {
        parent::__construct();

        $this->canSee(self::managesRoles(...));
    }

    public function menu(Request $request): MenuSection
    {
        return MenuSection::make(__('nova-permissions::menu.title'))
            ->path(self::PATH)
            ->icon('shield-check');
    }

    /**
     * A link to the tool for an app's own main menu, shown to the users who may open it.
     */
    public static function menuItem(): MenuItem
    {
        return MenuItem::link(__('nova-permissions::menu.title'), self::PATH)
            ->canSee(self::managesRoles(...));
    }

    private static function managesRoles(Request $request): bool
    {
        return $request->user()?->can(app(ManagePermission::class)->name()) ?? false;
    }
}
