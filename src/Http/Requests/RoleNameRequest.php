<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Http\Requests;

use Igne\NovaPermissions\Roles\Contracts\RoleStore;
use Igne\NovaPermissions\Roles\StoredRole;
use Illuminate\Validation\Validator;

/**
 * A request that names a role: a new role, a copy or a new name. The name must be free; renaming
 * a role to its own name is allowed.
 */
class RoleNameRequest extends RoleRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(RoleStore $roleStore): array
    {
        return [
            function (Validator $validator) use ($roleStore): void {
                if ($validator->errors()->has('name') || ! $this->isTaken($roleStore, $this->name())) {
                    return;
                }

                $validator->errors()->add('name', __('nova-permissions::refusals.duplicate_name'));
            },
        ];
    }

    public function name(): string
    {
        return trim($this->string('name')->toString());
    }

    /**
     * The role the name belongs to now, which may keep it; none for a new role or a copy.
     */
    protected function renamedRole(): ?StoredRole
    {
        return null;
    }

    private function isTaken(RoleStore $roleStore, string $name): bool
    {
        $renamed = $this->renamedRole();

        return collect($roleStore->roles())->contains(static fn (StoredRole $role): bool => mb_strtolower($role->name) === mb_strtolower($name)
            && $role->key !== $renamed?->key);
    }
}
