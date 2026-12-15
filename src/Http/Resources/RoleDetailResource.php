<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Http\Resources;

use Igne\NovaPermissions\Tool\Views\RoleDetail;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A role opened in the tool.
 */
final class RoleDetailResource extends JsonResource
{
    public function __construct(private readonly RoleDetail $roleDetail)
    {
        parent::__construct($roleDetail);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'key' => $this->roleDetail->role->key,
            'name' => $this->roleDetail->role->name,
            'isAppRole' => $this->roleDetail->isAppRole,
            'permissionNames' => $this->roleDetail->permissionNames,
            'impliedBy' => (object) $this->roleDetail->impliedBy,
            'holderCount' => $this->roleDetail->holderCount,
            'mayEdit' => $this->roleDetail->mayEdit,
            'editDenialReason' => $this->roleDetail->editDenialReason,
            'mayRename' => $this->roleDetail->mayRename,
            'renameDenialReason' => $this->roleDetail->renameDenialReason,
            'mayDelete' => $this->roleDetail->mayDelete,
            'deleteDenialReason' => $this->roleDetail->deleteDenialReason,
            'ungrantable' => (object) $this->roleDetail->ungrantable,
        ];
    }
}
