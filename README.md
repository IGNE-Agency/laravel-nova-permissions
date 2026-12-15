# igne-agency/laravel-nova-permissions

Role and permission management for [Laravel Nova](https://nova.laravel.com) 5, built on [igne-agency/laravel-permissions](https://github.com/IGNE-Agency/laravel-permissions). Administrators decide which permissions belong to which role, copy, create, rename and delete custom roles, and assign users to roles. It works with [spatie/laravel-permission](https://github.com/spatie/laravel-permission), or with the app's own role store.

## Why

laravel-permissions builds the permission names from the app's models, action classes and enums, and stores nothing: roles, labels and admin screens are left to the app. Every app then builds its own role screen, and the public Nova permission packages sync whatever the request posts. That leaves the escalation paths open: an administrator who copies their own role, adds a permission and assigns the copy to themselves. This package is that screen once, tested, with one coded rule class that decides who may edit, grant, assign, rename and delete, and that by default stops anyone from editing a role they hold or changing their own roles.

## Features

| Feature | Default | Turn it on or off |
|---|---|---|
| A Nova tool to manage roles, their permissions and their users | Off | Add `new PermissionsTool` to Nova's tools; see [Role management tool](docs/tool.md). |
| A `Roles` field to show and change a user's roles on the user resource | Off | Add `Roles::make(__('Roles'))` to the user resource; see [Fields](docs/fields.md). |
| A read-only `Permissions` field with what a user may do and where each permission comes from | Off | Add `Permissions::make(__('Permissions'))` to the user resource; see [Fields](docs/fields.md#permissions). |
| Roles stored with spatie/laravel-permission, or with the app's own store | On with spatie | Bind your own `RoleStore`; see [Role store](docs/role-store.md). |
| A `manageRoles` permission to open the tool, in every space or only some | Every space | `nova-permissions.spaces`; see [Role store](docs/role-store.md#the-manage-permission). |
| Roles of the app's own role enum can never be renamed or deleted | Off | `nova-permissions.app_roles`; see [Rules](docs/rules.md). |
| Nobody edits a role they hold or changes their own roles, enforced on the server and not skipped by `Gate::before` | On | Extend and bind `RoleEditRule`; see [Rules](docs/rules.md). |

## Requirements

- PHP 8.4
- Laravel 13
- Laravel Nova 5.11 or later
- igne-agency/laravel-permissions 0.3
- Optional: spatie/laravel-permission 7 or 8

## Install

```bash
composer require igne-agency/laravel-nova-permissions
```

Publish the config to change the defaults, and the translations to change the package's texts:

```bash
php artisan vendor:publish --tag=nova-permissions-config
php artisan vendor:publish --tag=nova-permissions-lang
```

## Documentation

- [Role management tool](docs/tool.md)
- [Fields](docs/fields.md)
- [Role store](docs/role-store.md)
- [Rules](docs/rules.md)
- [Development](docs/development.md)
