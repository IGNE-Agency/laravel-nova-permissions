<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Tests\Fixtures\Nova;

use Igne\NovaPermissions\Fields\Permissions;
use Igne\NovaPermissions\Fields\Roles;
use Igne\NovaPermissions\Tests\Fixtures\User;
use Laravel\Nova\Fields\Field;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Password;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Resource;

/**
 * The app's user resource, with the roles and permissions fields.
 *
 * @extends resource<User>
 */
final class UserResource extends Resource
{
    /**
     * @var class-string<User>
     */
    public static $model = User::class;

    /**
     * @var string
     */
    public static $title = 'name';

    /**
     * @var list<string>
     */
    public static $search = ['name', 'email'];

    public static function uriKey(): string
    {
        return 'users';
    }

    /**
     * @return list<Field>
     */
    public function fields(NovaRequest $request): array
    {
        return [
            ID::make(),
            Text::make('Name')->rules('required'),
            Text::make('Email')->rules('required', 'email'),
            Password::make('Password')->onlyOnForms()->creationRules('required'),
            Roles::make('Roles'),
            Permissions::make('Permissions'),
        ];
    }
}
