# Fields

Fields for the app's Nova user resource.

## Roles

`Roles` shows the roles a user holds and lets an administrator change them on the user's form.

```php
use Igne\NovaPermissions\Fields\Roles;

public function fields(NovaRequest $request): array
{
    return [
        // ...
        Roles::make(__('Roles')),
    ];
}
```

- **Index and detail** show the user's roles as badges.
- **Create and update forms** show a checkbox per role. A role the editor may not give this user or take away is locked, with the reason from the [role edit rule](rules.md) as its tooltip.
- **The editor's own user** gets a read-only field. Nova leaves read-only fields out of validation and saving, so roles sent for the editor's own user are ignored on the server too.

The form sends the chosen role keys as a JSON list. Before Nova saves the user, the field checks the change against the rule: every role it adds or takes away must be one the editor may assign (`RoleEditRule::mayAssign`), and the roles and direct permissions the user holds afterwards must not reach into two exclusive spaces. A refusal is a validation error on the field, with the reason as its message, and nothing is saved.

Once Nova saved the user, the field applies the change in the same transaction: it takes the dropped roles away first and then adds the new ones, through the same actions as the [role management tool](tool.md), so a user can switch between roles of two exclusive spaces in one save.

The field belongs on the resource of the guard's user model, which must hold roles (spatie's `HasRoles`). On any other resource it throws a `NovaPermissionsException`.

## Permissions

`Permissions` shows what a user may do, read-only. It is not on forms.

```php
use Igne\NovaPermissions\Fields\Permissions;

Permissions::make(__('Permissions')),
```

- **Index** shows a dot per space: ● the whole space, ◐ part of it, ○ none of it. Hovering a dot lists the permissions it stands for.
- **Detail** shows the same dots and a "Show details" toggle. The toggle opens a compact list of every permission the user holds, under its space and subject, with where it comes from: "via Editors, Writers" for the roles that grant it, "direct" for a permission given to the user itself, and "(implied)" for one that another permission implies, such as view through update. Above 20 lines the list gets a search box.

The field's meta holds `summary` (per space: `space`, `label`, `state`, `grantedNames`, `total`, over the granted and implied names) and, off the index, `granted` (space → subject → permission with `name`, `label`, `roles`, `direct` and `implied`). Labels come from the permission tree, as in the [role management tool](tool.md).

The lookup takes a fixed number of queries however many roles the user holds: the store loads every role's permissions in one go (`RoleStore::rolePermissionNames`).
