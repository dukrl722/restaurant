<?php

declare(strict_types = 1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class UpdatePasswordRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'current_password'],
            'password'         => ['required', 'string', 'confirmed', Password::min(8), 'different:current_password'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'current_password.current_password' => __('The current password is incorrect.'),
            'password.different'                => __('Choose a password different from the current one.'),
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['current_password' => __('current password'), 'password' => __('new password')];
    }
}
