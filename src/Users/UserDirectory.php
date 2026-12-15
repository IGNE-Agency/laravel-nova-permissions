<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Users;

use Igne\NovaPermissions\Exceptions\NovaPermissionsException;
use Igne\NovaPermissions\Roles\RoleGuard;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The users of the configured guard's Eloquent provider: finding one by its key, searching them
 * and the title the tool shows for one.
 */
final readonly class UserDirectory
{
    public function __construct(
        private RoleGuard $guard,
        private Config $config,
    ) {}

    public function find(string $key): (Authorizable&Model)|null
    {
        $model = $this->query()->whereKey($key)->first();

        return $model instanceof Authorizable ? $model : null;
    }

    /**
     * One page of the users, matched against the search when there is one.
     *
     * @return LengthAwarePaginator<int, Model>
     */
    public function search(?string $search, int $pageNumber, int $pageSize): LengthAwarePaginator
    {
        return $this->matching($this->query(), $search)->paginate($pageSize, ['*'], 'pageNumber', $pageNumber);
    }

    /**
     * The query narrowed to the users that match the search on one of the search columns, ordered
     * by their title.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function matching(Builder $query, ?string $search): Builder
    {
        if ($search !== null && $search !== '') {
            $query->where(function (Builder $query) use ($search): void {
                foreach ($this->searchColumns() as $column) {
                    $query->orWhere($column, 'like', '%'.$search.'%');
                }
            });
        }

        return $query->orderBy($this->titleColumn());
    }

    /**
     * The user's key as the tool's API passes it.
     */
    public function key(Model $user): string
    {
        $key = $user->getKey();

        return \is_int($key) || \is_string($key) ? (string) $key : '';
    }

    public function title(Model $user): string
    {
        $title = $user->getAttribute($this->titleColumn());

        return \is_scalar($title) ? (string) $title : '';
    }

    /**
     * @return Builder<Model>
     */
    private function query(): Builder
    {
        return $this->modelClass()::query();
    }

    /**
     * @return class-string<Model>
     */
    private function modelClass(): string
    {
        $provider = $this->config->get('auth.guards.'.$this->guard->name().'.provider');
        $model = \is_string($provider) ? $this->config->get('auth.providers.'.$provider.'.model') : null;

        return \is_string($model) && is_a($model, Model::class, true) && is_a($model, Authorizable::class, true)
            ? $model
            : throw NovaPermissionsException::invalidConfig('nova-permissions.guard', 'the guard\'s user provider must use an Eloquent model that can be authorized');
    }

    /**
     * @return list<string>
     */
    private function searchColumns(): array
    {
        $columns = $this->config->get('nova-permissions.users.search', []);

        return \is_array($columns) ? array_values(array_filter($columns, is_string(...))) : [];
    }

    private function titleColumn(): string
    {
        $column = $this->config->get('nova-permissions.users.title');

        return \is_string($column) ? $column : throw NovaPermissionsException::invalidConfig('nova-permissions.users.title', 'must name a column');
    }
}
