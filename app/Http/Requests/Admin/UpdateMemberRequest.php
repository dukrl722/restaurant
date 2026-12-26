<?php

declare(strict_types = 1);

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Container\Attributes\RouteParameter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMemberRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(#[RouteParameter('member')] User $member): array
    {
        return [
            'name'  => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($member)],
            'role'  => ['required', Rule::enum(Role::class)->only(Role::staff())],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['role' => __('role')];
    }
}
