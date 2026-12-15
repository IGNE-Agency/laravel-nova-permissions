<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Actions;

use Closure;
use Igne\NovaPermissions\Roles\Contracts\RoleStore;
use Illuminate\Support\Facades\DB;

/**
 * Runs a role change in one transaction, and forgets the cached permissions once it is committed:
 * spatie flushes its cache inside the transaction, so a concurrent request can cache the old state
 * again before the commit.
 */
final readonly class CommitsRoleChanges
{
    public function __construct(private RoleStore $roleStore) {}

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $change
     * @return TResult
     */
    public function commit(Closure $change): mixed
    {
        return DB::transaction(function () use ($change): mixed {
            DB::afterCommit($this->roleStore->forgetCachedPermissions(...));

            return $change();
        });
    }
}
