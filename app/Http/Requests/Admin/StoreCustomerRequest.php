<?php

declare(strict_types = 1);

namespace App\Http\Requests\Admin;

use App\Enums\CustomerCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'string', 'email', 'max:255', Rule::unique('users')],
            'category' => ['required', Rule::enum(CustomerCategory::class)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['category.required' => __('Choose the category.')];
    }
}
