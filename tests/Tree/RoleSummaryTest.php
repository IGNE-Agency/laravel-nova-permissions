<?php

declare(strict_types=1);

use Igne\NovaPermissions\Tests\Fixtures\Enums\Space;
use Igne\NovaPermissions\Tree\RoleSummary;
use Igne\NovaPermissions\Tree\SpaceSummary;

it('marks each space full, partial or none', function (): void {
    $summary = app(RoleSummary::class)->summarize([...permissions()->in(Space::ADMIN)->names(), 'staff:access']);

    expect(array_map(static fn (SpaceSummary $space): array => [$space->space, $space->state], $summary))->toBe([
        ['admin', SpaceSummary::FULL],
        ['staff', SpaceSummary::PARTIAL],
        ['customer', SpaceSummary::NONE],
    ])
        ->and($summary[1]->grantedNames)->toBe(['staff:access'])
        ->and($summary[1]->total)->toBe($summary[0]->total);
});
