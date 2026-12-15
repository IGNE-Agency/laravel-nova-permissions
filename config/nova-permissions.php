<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Nova permissions
|--------------------------------------------------------------------------
|
| The settings of the igne-agency/laravel-nova-permissions package. Publish
| this file with "php artisan vendor:publish --tag=nova-permissions-config"
| to change them. A RoleStore or RoleEditRule the app binds itself wins
| over the package's.
|
*/

return [

    /*
    |--------------------------------------------------------------------------
    | Guard
    |--------------------------------------------------------------------------
    |
    | The auth guard whose roles and permissions the package manages. Every
    | role and permission it reads or writes is scoped to it. Null uses
    | auth.defaults.guard.
    |
    */

    'guard' => null,

    /*
    |--------------------------------------------------------------------------
    | App roles
    |--------------------------------------------------------------------------
    |
    | The app's role enum: a backed enum whose values are the names of the
    | roles the app itself relies on. Those roles can never be renamed or
    | deleted; every other role is a custom role. Null makes every role
    | custom.
    |
    */

    'app_roles' => null,

    /*
    |--------------------------------------------------------------------------
    | Spaces
    |--------------------------------------------------------------------------
    |
    | The spaces of the permissions.spaces enum the "manageRoles" permission
    | exists in, as a list of enum cases. Only users with it in one of these
    | spaces open the role management tool. Null means every space.
    |
    */

    'spaces' => null,

    /*
    |--------------------------------------------------------------------------
    | Users
    |--------------------------------------------------------------------------
    |
    | How the tool shows and finds users when it lists a role's users and
    | when an administrator adds one: the attribute shown as the user's
    | title, and the columns a search matches.
    |
    */

    'users' => [
        'title' => 'name',
        'search' => ['name', 'email'],
    ],

];
