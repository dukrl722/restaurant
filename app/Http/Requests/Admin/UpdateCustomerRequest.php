<?php

declare(strict_types = 1);

namespace App\Http\Requests\Admin;

use App\Enums\CustomerCategory;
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
            'name'         => ['required', 'string', 'max:255'],
            'email'        => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($customer)],
            'category'     => ['required', Rule::enum(CustomerCategory::class)],
            'registration' => ['nullable', 'required_unless:category,' . CustomerCategory::Visitor->value, 'string', 'max:30', 'regex:/^[A-Za-z0-9.\/-]+$/', Rule::unique('users')->ignore($customer)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'category.required'            => __('Choose the category.'),
            'registration.required_unless' => __('Enter the registration number. Only visitors can go without one.'),
            'registration.regex'           => __('Use only letters, numbers, dots, hyphens and slashes, without spaces.'),
            'registration.unique'          => __('This registration number already belongs to another person.'),
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['registration' => __('registration number')];
    }
}
