<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Fields;

use Closure;
use Igne\NovaPermissions\Actions\ApplyRoleSelection;
use Igne\NovaPermissions\Assignments\RoleSelection;
use Igne\NovaPermissions\Assignments\RoleSelectionCheck;
use Igne\NovaPermissions\Exceptions\NovaPermissionsException;
use Igne\NovaPermissions\Roles\Contracts\RoleStore;
use Igne\NovaPermissions\Roles\StoredRole;
use Igne\NovaPermissions\Rules\RoleEditRule;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Laravel\Nova\Fields\Field;
use Laravel\Nova\Http\Requests\NovaRequest;

/**
 * A user's roles on their Nova resource: badges on index and detail, a choice of roles on forms.
 * The form sends the chosen role keys as JSON. The choice is checked against the role edit rule
 * and the exclusive spaces before Nova saves the user, and applied through the assign and remove
 * actions after it saved them. A user's own roles are read-only.
 */
final class Roles extends Field
{
    /**
     * @var string
     */
    public $component = 'nova-permissions-roles-field';

    public function __construct(string $name, ?string $attribute = null)
    {
        parent::__construct($name, $attribute);

        $this->readonly(fn (NovaRequest $request): bool => $this->editsOwnRoles($request));
        $this->rules(fn (NovaRequest $request): array => ['required', 'json', $this->selectionRule($request)]);
        $this->fillUsing(fn (NovaRequest $request, object $model, string $attribute, string $requestAttribute): ?Closure => $this->applyAfterSave($request, $model, $requestAttribute));
    }

    /**
     * The roles the user holds, as key and name.
     *
     * @param  \Laravel\Nova\Resource|Model|object|array<array-key, mixed>  $resource
     */
    #[\Override]
    public function resolve($resource, ?string $attribute = null): void
    {
        $this->resource = $resource;

        $this->value = $resource instanceof Model && $resource->exists
            ? array_map(self::option(...), $this->roleStore()->rolesOf(self::user($resource)))
            : [];
    }

    /**
     * On forms, every role with whether the editor may give it to this user or take it away.
     *
     * @return array<string, mixed>
     */
    #[\Override]
    public function jsonSerialize(): array
    {
        $request = app(NovaRequest::class);

        if (! $request->isCreateOrAttachRequest() && ! $request->isUpdateOrUpdateAttachedRequest()) {
            return parent::jsonSerialize();
        }

        return [...parent::jsonSerialize(), 'options' => $this->assignableOptions(self::editor($request), self::user($this->resource))];
    }

    /**
     * Whether the editor is looking at their own user, whose roles they may not change.
     */
    private function editsOwnRoles(NovaRequest $request): bool
    {
        $editor = $request->user();

        return $request->resourceId !== null
            && $editor instanceof Model
            && $editor->is($request->findModel());
    }

    private function selectionRule(NovaRequest $request): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($request): void {
            $roleKeys = self::roleKeys($value);

            if ($roleKeys === null || $this->unknownKeys($roleKeys) !== []) {
                $fail(__('nova-permissions::fields.roles.invalid'));

                return;
            }

            $editor = self::editor($request);
            $selection = $this->selection($this->targetUser($request), $roleKeys);
            $roleSelectionCheck = app(RoleSelectionCheck::class);

            if (! $roleSelectionCheck->mayApply($editor, $selection)) {
                $fail($roleSelectionCheck->denialReason($editor, $selection));
            }
        };
    }

    /**
     * The callback Nova runs once it saved the user, which gives them the chosen roles.
     */
    private function applyAfterSave(NovaRequest $request, object $model, string $requestAttribute): ?Closure
    {
        if (! $request->exists($requestAttribute)) {
            return null;
        }

        $roleKeys = self::roleKeys($request->input($requestAttribute))
            ?? throw ValidationException::withMessages([$requestAttribute => __('nova-permissions::fields.roles.invalid')]);

        return function () use ($request, $model, $roleKeys): void {
            $user = self::user($model);

            app(ApplyRoleSelection::class)->handle(self::editor($request), $this->selection($user, $roleKeys));
        };
    }

    /**
     * @param  list<string>  $roleKeys
     */
    private function selection(Authorizable&Model $user, array $roleKeys): RoleSelection
    {
        $currentRoles = $user->exists ? $this->roleStore()->rolesOf($user) : [];

        return RoleSelection::of($user, $currentRoles, array_map(
            fn (string $key): StoredRole => $this->roleStore()->find($key)
                ?? throw ValidationException::withMessages([$this->attribute => __('nova-permissions::fields.roles.invalid')]),
            $roleKeys,
        ));
    }

    /**
     * @param  list<string>  $roleKeys
     * @return list<string>
     */
    private function unknownKeys(array $roleKeys): array
    {
        $knownKeys = array_map(static fn (StoredRole $role): string => $role->key, $this->roleStore()->roles());

        return array_values(array_diff($roleKeys, $knownKeys));
    }

    /**
     * @return list<array{key: string, name: string, assignable: bool, reason: string|null}>
     */
    private function assignableOptions(Authorizable&Model $editor, Authorizable&Model $user): array
    {
        $roleEditRule = app(RoleEditRule::class);

        return array_map(static function (StoredRole $role) use ($roleEditRule, $editor, $user): array {
            $assignable = $roleEditRule->mayAssign($editor, $user, $role);

            return [
                ...self::option($role),
                'assignable' => $assignable,
                'reason' => $assignable ? null : $roleEditRule->assignDenialReason($editor, $user, $role),
            ];
        }, $this->roleStore()->roles());
    }

    /**
     * The user the form edits, or a new one on the create form.
     */
    private function targetUser(NovaRequest $request): Authorizable&Model
    {
        return self::user($request->resourceId === null ? $request->model() : $request->findModelOrFail());
    }

    /**
     * The chosen role keys from the form's JSON, or null when it is not a list of keys.
     *
     * @return list<string>|null
     */
    private static function roleKeys(mixed $value): ?array
    {
        $roleKeys = \is_string($value) ? json_decode($value, true) : null;

        if (! \is_array($roleKeys) || ! array_is_list($roleKeys)) {
            return null;
        }

        $stringKeys = array_values(array_filter($roleKeys, is_string(...)));

        return \count($stringKeys) === \count($roleKeys) ? array_values(array_unique($stringKeys)) : null;
    }

    /**
     * @return array{key: string, name: string}
     */
    private static function option(StoredRole $role): array
    {
        return ['key' => $role->key, 'name' => $role->name];
    }

    private static function editor(NovaRequest $request): Authorizable&Model
    {
        $editor = $request->user();

        return $editor instanceof Authorizable && $editor instanceof Model ? $editor : throw new AuthenticationException;
    }

    private static function user(mixed $model): Authorizable&Model
    {
        return $model instanceof Authorizable && $model instanceof Model
            ? $model
            : throw NovaPermissionsException::fieldOnNonUser(self::class, get_debug_type($model));
    }

    private function roleStore(): RoleStore
    {
        return app(RoleStore::class);
    }
}
