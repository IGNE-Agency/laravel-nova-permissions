<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Http\Resources;

use Igne\NovaPermissions\Tool\Views\RoleHolder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A user that holds a role.
 */
final class RoleHolderResource extends JsonResource
{
    public function __construct(private readonly RoleHolder $roleHolder)
    {
        parent::__construct($roleHolder);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'key' => $this->roleHolder->key,
            'title' => $this->roleHolder->title,
            'mayRemove' => $this->roleHolder->mayRemove,
            'removeDenialReason' => $this->roleHolder->removeDenialReason,
        ];
    }
}
