<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * A change to a role or to a user's roles that the package refuses: the rule denies it, it names
 * a permission that does not exist, or it would break the access guard. The message is the
 * translated reason shown to the user; the code is stable for the client to act on. Rendered as
 * an RFC 9457 problem.
 */
final class RoleChangeRefusedException extends RuntimeException
{
    public const string ROLE_LOCKED = 'role_locked';

    public const string PERMISSION_NOT_GRANTABLE = 'permission_not_grantable';

    public const string EXCLUSIVE_SPACE_CONFLICT = 'exclusive_space_conflict';

    public const string ROLE_HAS_HOLDERS = 'role_has_holders';

    public const string UNKNOWN_PERMISSION = 'unknown_permission';

    public const string SELF_ASSIGNMENT = 'self_assignment';

    private function __construct(
        public readonly string $problemCode,
        public readonly int $status,
        string $reason,
    ) {
        parent::__construct($reason);
    }

    public static function roleLocked(string $reason): self
    {
        return new self(self::ROLE_LOCKED, 403, $reason);
    }

    public static function selfAssignment(string $reason): self
    {
        return new self(self::SELF_ASSIGNMENT, 403, $reason);
    }

    public static function permissionNotGrantable(string $reason): self
    {
        return new self(self::PERMISSION_NOT_GRANTABLE, 403, $reason);
    }

    public static function exclusiveSpaceConflict(): self
    {
        return new self(self::EXCLUSIVE_SPACE_CONFLICT, 409, __('nova-permissions::refusals.exclusive_space_conflict'));
    }

    public static function roleHasHolders(int $holderCount): self
    {
        return new self(self::ROLE_HAS_HOLDERS, 409, trans_choice('nova-permissions::refusals.role_has_holders', $holderCount, ['count' => $holderCount]));
    }

    /**
     * @param  list<string>  $permissionNames
     */
    public static function unknownPermission(array $permissionNames): self
    {
        return new self(self::UNKNOWN_PERMISSION, 422, __('nova-permissions::refusals.unknown_permission', ['names' => implode(', ', $permissionNames)]));
    }

    public function render(): JsonResponse
    {
        return new JsonResponse([
            'type' => 'about:blank',
            'title' => __('nova-permissions::refusals.title'),
            'status' => $this->status,
            'detail' => $this->getMessage(),
            'code' => $this->problemCode,
        ], $this->status, ['Content-Type' => 'application/problem+json']);
    }
}
