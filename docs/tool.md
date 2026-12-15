# Role management tool

A Nova tool at `/nova/nova-permissions` where administrators manage roles: which permissions each role has, custom roles (create, copy, rename, delete) and which users hold a role.

## Registering the tool

Add it to the tools of the app's `NovaServiceProvider`:

```php
use Igne\NovaPermissions\Tool\PermissionsTool;

public function tools(): array
{
    return [new PermissionsTool];
}
```

Only users who hold the `manageRoles` permission (see [Role store](role-store.md#the-manage-permission)) see the tool and reach its routes. Both the page and the API also run Nova's API middleware, so the `viewNova` gate applies too.

## Custom menus

The tool adds its own section to Nova's default menu. An app that builds its own main menu adds the link with `PermissionsTool::menuItem()`, which is only shown to users who may open the tool:

```php
Nova::mainMenu(fn (Request $request) => [
    MenuSection::make(__('Settings'), [
        PermissionsTool::menuItem(),
    ]),
]);
```

## Endpoints

The tool's page talks to a JSON API under `/nova-vendor/nova-permissions`. Every write asks the [role edit rule](rules.md) on the server, whatever the page shows. Keys are camelCase.

| Method and path | What it does |
|---|---|
| `GET roles` | Every role: `key`, `name`, `isAppRole`, `summary` per space (`full`, `partial`, `none`, with the granted names), `mayEdit` and `editDenialReason`; `meta.mayCreate` and `meta.createDenialReason`. |
| `GET tree` | Every permission, grouped space → subject → action and scope, with labels. |
| `GET roles/{role}` | The role's `permissionNames`, `impliedBy` (per implied name, the granted names that imply it), `holderCount`, every `may*` flag with its reason, and `ungrantable` (per name the editor may not grant, the reason). |
| `POST roles` | Create a role: `{"name": "…"}`. |
| `PATCH roles/{role}` | Rename a role: `{"name": "…"}`. |
| `DELETE roles/{role}` | Delete a role nobody holds. |
| `POST roles/{role}/copy-preview` | The permissions a copy would leave out because the editor may not grant them. |
| `POST roles/{role}/copy` | Copy a role, without those permissions: `{"name": "…"}`. |
| `PATCH roles/{role}/permissions` | Grant and revoke as a diff: `{"grant": [], "revoke": []}`. Two editors who change different permissions of one role both keep their change. |
| `GET roles/{role}/users?search=&pageNumber=&pageSize=` | One page of the role's users, each with `mayRemove` and its reason. |
| `GET users?search=&pageNumber=&pageSize=` | Users to add, matched on `nova-permissions.users.search` and shown by `nova-permissions.users.title`. |
| `POST roles/{role}/users` | Give a user the role: `{"user": key}`. |
| `DELETE roles/{role}/users/{user}` | Take the role away from a user. |

Every change runs in one transaction, and the cached permissions are flushed again once it is committed.

## Errors

A refused change is an RFC 9457 problem (`application/problem+json`) with a stable `code` and the translated reason in `detail`:

| Code | Status | When |
|---|---|---|
| `role_locked` | 403 | The rule refuses the change to this role: one the editor holds, an app role to rename or delete, or the app's own rule. |
| `self_assignment` | 403 | The change is to the editor's own roles. |
| `permission_not_grantable` | 403 | `mayGrant` refuses one of the permissions. |
| `exclusive_space_conflict` | 409 | The role would reach into two spaces that exclude each other, or a user would hold access to both. |
| `role_has_holders` | 409 | Users still hold the role that is to be deleted. |
| `unknown_permission` | 422 | A permission name that laravel-permissions does not list, or that is not stored for the configured guard. |
| `validation_failed` | 422 | Invalid input, with the messages per field in `errors`. |

The access guard's role checks look roles up through laravel-permissions' `ResolvesRolePermissions`, which spatie's version does within the user's default guard: keep `nova-permissions.guard` the user model's default guard, or bind your own lookup.
