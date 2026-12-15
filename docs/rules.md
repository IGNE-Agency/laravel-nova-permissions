# Rules

One class decides who may do what with roles: `Igne\NovaPermissions\Rules\RoleEditRule`. Every write the package does asks it first, on the server, per role, per permission and per user. Opening the tool goes through the Gate (the `manageRoles` permission); everything after that goes through this class.

## Methods and defaults

Every `may*` method returns a `bool` and nothing else. Its `*DenialReason` method returns the translated sentence the tool shows when the answer is no.

| Method | Default | Reason |
|---|---|---|
| `mayCreate($editor)` | The editor holds `manageRoles`. Also asked before copying a role. | `createDenialReason($editor)` |
| `mayEdit($editor, $role)` | The editor holds `manageRoles` and does **not** hold the role. | `editDenialReason($editor, $role)` |
| `mayGrant($editor, $role, $permissionName)` | `true`: every permission. | `grantDenialReason(...)` |
| `mayAssign($editor, $user, $role)` | The editor holds `manageRoles`, the user is not the editor, and `mayEdit` on the role. Asked for giving and for taking away. | `assignDenialReason(...)` |
| `mayRename($editor, $role)` | `mayEdit`, and the role is not an app role. | `renameDenialReason(...)` |
| `mayDelete($editor, $role)` | `mayEdit`, and the role is not an app role. | `deleteDenialReason(...)` |

App roles are the values of the enum in `nova-permissions.app_roles`: roles the app's code relies on. Every other role is a custom role.

## Overriding

Extend the class and bind the subclass in a service provider's `register()`. The package resolves the rule from the container every time, so the binding applies everywhere:

```php
use Igne\NovaPermissions\Rules\RoleEditRule;

final class AppRoleEditRule extends RoleEditRule
{
    /**
     * Admins edit the lawyer and finance roles, nothing else.
     */
    public function mayEdit(Authorizable&Model $editor, StoredRole $role): bool
    {
        return parent::mayEdit($editor, $role)
            && in_array($role->name, [Role::LAWYER->value, Role::FINANCE->value], true);
    }
}

$this->app->bind(RoleEditRule::class, AppRoleEditRule::class);
```

The default reasons call the `may*` methods, so an override shows up in them; a denial they cannot explain falls back to a general sentence. Override the matching `*DenialReason` method to explain your own rule better.

Some examples:

- **Admins may give their own role to colleagues.** Override `mayAssign` to drop the `mayEdit` part for roles the editor holds, but keep the check that the user is not the editor:

  ```php
  public function mayAssign(Authorizable&Model $editor, Authorizable&Model $user, StoredRole $role): bool
  {
      return $this->managesRoles($editor) && ! $editor->is($user);
  }
  ```

- **Only grant what you hold.** Override `mayGrant`:

  ```php
  public function mayGrant(Authorizable&Model $editor, StoredRole $role, string $permissionName): bool
  {
      return $editor->can($permissionName);
  }
  ```

The constructor gives subclasses the `RoleStore` (`$this->roleStore`), the app roles (`$this->appRoles`) and the manage permission's name (`$this->managePermission`); `managesRoles($editor)` checks the manage permission.

## Why `mayGrant` allows everything by default

"Only grant what you hold" sounds safe, but it breaks apps with exclusive spaces: an administrator in the admin space can never hold a customer portal's permissions (the access guard forbids combining them), so they could never build a customer role. Projects without that setup code the rule in `mayGrant`, as above.

## The copy-role loophole

A naive "you cannot edit your own role" leaves a way around it: copy your own role, add a permission to the copy (you do not hold the copy, so you may edit it), then assign the copy to yourself. The defaults close it at the last step: `mayAssign` never lets an editor change their own roles. Copying your own role is still allowed, so an administrator can base a new role on theirs and give it to a colleague.

## Super admins and `Gate::before`

Many apps let a super admin through everything with `Gate::before(fn ($user) => $user->isSuperAdmin() ?: null)`. That callback answers the Gate's checks, and the package never asks the Gate for these rules: it calls `RoleEditRule` directly. So a super admin may still not edit a role they hold or change their own roles. The `manageRoles` check inside the rule does go through the Gate (`$editor->can(...)`), so the super admin opens the tool and edits every role they do not hold.
