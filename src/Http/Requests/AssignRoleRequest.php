<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Http\Requests;

use Igne\NovaPermissions\Users\UserDirectory;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Validator;

/**
 * The user to give the role in the route.
 */
final class AssignRoleRequest extends RoleRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'user' => ['required'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(UserDirectory $userDirectory): array
    {
        return [
            function (Validator $validator) use ($userDirectory): void {
                if (! $validator->errors()->has('user') && $userDirectory->find($this->string('user')->toString()) === null) {
                    $validator->errors()->add('user', __('validation.exists', ['attribute' => 'user']));
                }
            },
        ];
    }

    public function targetUser(): Authorizable&Model
    {
        return $this->container->make(UserDirectory::class)->find($this->string('user')->toString())
            ?? throw new \LogicException('The user was validated to exist.');
    }
}
