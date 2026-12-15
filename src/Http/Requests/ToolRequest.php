<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Http\Requests;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;

/**
 * A request to the tool's API. The tool's middleware lets only users who may manage roles in; the
 * actions ask the role edit rule for every change. Invalid input becomes an RFC 9457 problem.
 */
class ToolRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * The user making the change.
     */
    public function editor(): Authorizable&Model
    {
        return $this->user() ?? throw new AuthenticationException;
    }

    protected function failedValidation(Validator $validator): never
    {
        throw new HttpResponseException(new JsonResponse([
            'type' => 'about:blank',
            'title' => __('nova-permissions::refusals.invalid'),
            'status' => 422,
            'code' => 'validation_failed',
            'errors' => $validator->errors()->toArray(),
        ], 422, ['Content-Type' => 'application/problem+json']));
    }
}
