<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TeamMemberRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($this->route('member'))],
            'role' => ['required', Rule::enum(Role::class)->only(Role::staff())],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['role' => 'perfil'];
    }
}
