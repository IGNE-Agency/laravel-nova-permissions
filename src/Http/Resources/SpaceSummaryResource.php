<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Http\Resources;

use Igne\NovaPermissions\Tree\SpaceSummary;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One dot of a role's summary: how much of a space it covers.
 */
final class SpaceSummaryResource extends JsonResource
{
    public function __construct(private readonly SpaceSummary $spaceSummary)
    {
        parent::__construct($spaceSummary);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'space' => $this->spaceSummary->space,
            'label' => $this->spaceSummary->label,
            'state' => $this->spaceSummary->state,
            'grantedNames' => $this->spaceSummary->grantedNames,
            'total' => $this->spaceSummary->total,
        ];
    }
}
