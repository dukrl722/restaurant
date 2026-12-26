<?php

declare(strict_types = 1);

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Container\Attributes\RouteParameter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCustomerRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(#[RouteParameter('customer')] User $customer): array
    {
        return [
            'name'  => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($customer)],
        ];
    }
}
