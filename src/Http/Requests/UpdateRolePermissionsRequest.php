<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Http\Requests;

use Igne\NovaPermissions\Actions\PermissionChange;

/**
 * The permissions to grant to and revoke from the role in the route.
 */
final class UpdateRolePermissionsRequest extends RoleRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'grant' => ['present', 'array'],
            'grant.*' => ['string', 'distinct'],
            'revoke' => ['present', 'array'],
            'revoke.*' => ['string', 'distinct'],
        ];
    }

    public function change(): PermissionChange
    {
        return new PermissionChange($this->names('grant'), $this->names('revoke'));
    }

    /**
     * @return list<string>
     */
    private function names(string $key): array
    {
        return array_values(array_filter((array) $this->validated($key), is_string(...)));
    }
}
