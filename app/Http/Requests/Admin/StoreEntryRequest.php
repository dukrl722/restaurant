<?php

declare(strict_types = 1);

namespace App\Http\Requests\Admin;

use App\Enums\Meal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEntryRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50'],
            'meal' => ['required', Rule::enum(Meal::class)],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['code' => __('code')];
    }
}
