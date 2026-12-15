<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Http\Resources;

use Igne\NovaPermissions\Tool\Views\RoleOverview;
use Igne\NovaPermissions\Tree\SpaceSummary;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A role in the role list.
 */
final class RoleOverviewResource extends JsonResource
{
    public function __construct(private readonly RoleOverview $roleOverview)
    {
        parent::__construct($roleOverview);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'key' => $this->roleOverview->role->key,
            'name' => $this->roleOverview->role->name,
            'isAppRole' => $this->roleOverview->isAppRole,
            'summary' => array_map(static fn (SpaceSummary $summary): SpaceSummaryResource => new SpaceSummaryResource($summary), $this->roleOverview->summary),
            'mayEdit' => $this->roleOverview->mayEdit,
            'editDenialReason' => $this->roleOverview->editDenialReason,
        ];
    }
}
