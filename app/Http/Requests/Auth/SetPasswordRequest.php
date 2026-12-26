<?php

declare(strict_types = 1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class SetPasswordRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'token'    => ['required', 'string'],
            'email'    => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
        ];
    }

    /** @return array{token: string, email: string, password: string} */
    public function toData(): array
    {
        return [
            'token'    => $this->string('token')->toString(),
            'email'    => $this->string('email')->toString(),
            'password' => $this->string('password')->toString(),
        ];
    }
}
