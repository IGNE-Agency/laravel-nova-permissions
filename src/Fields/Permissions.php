<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Fields;

use Igne\NovaPermissions\Exceptions\NovaPermissionsException;
use Igne\NovaPermissions\Http\Resources\SpaceSummaryResource;
use Igne\NovaPermissions\Tree\RoleSummary;
use Igne\NovaPermissions\Tree\SpaceSummary;
use Igne\NovaPermissions\Users\PermissionSourceLookup;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Database\Eloquent\Model;
use Laravel\Nova\Fields\Field;
use Laravel\Nova\Http\Requests\NovaRequest;

/**
 * The permissions a user holds, read-only on their Nova resource: a dot per space on index and
 * detail, and on detail the list of permissions with the roles that grant each, whether it is
 * granted directly, or implied by another.
 */
final class Permissions extends Field
{
    /**
     * @var string
     */
    public $component = 'nova-permissions-permissions-field';

    public function __construct(string $name, ?string $attribute = null)
    {
        parent::__construct($name, $attribute);

        $this->exceptOnForms();
        $this->readonly();
    }

    /**
     * Puts the summary per space, and off the index the grouped permissions, in the field's meta.
     *
     * @param  \Laravel\Nova\Resource|Model|object|array<array-key, mixed>  $resource
     */
    #[\Override]
    public function resolve($resource, ?string $attribute = null): void
    {
        $this->resource = $resource;
        $this->value = null;

        if (! $resource instanceof Model || ! $resource->exists) {
            return;
        }

        $sources = app(PermissionSourceLookup::class)->of(self::user($resource));

        $this->withMeta([
            'summary' => array_map(
                static fn (SpaceSummary $summary): array => (new SpaceSummaryResource($summary))->resolve(),
                app(RoleSummary::class)->summarize($sources->effectiveNames()),
            ),
            'granted' => app(NovaRequest::class)->isResourceIndexRequest() ? [] : app(GrantedPermissions::class)->group($sources),
        ]);
    }

    private static function user(Model $model): Authorizable&Model
    {
        return $model instanceof Authorizable
            ? $model
            : throw NovaPermissionsException::fieldOnNonUser(self::class, $model::class);
    }
}
