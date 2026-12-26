<?php

declare(strict_types = 1);

namespace App\Http\Requests\Admin;

use App\Enums\Meal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CancelMealRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'date'   => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'meal'   => ['required', Rule::enum(Meal::class)],
            'reason' => ['required', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['date.after_or_equal' => __('Reservations from past days cannot be cancelled.')];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['reason' => __('reason')];
    }
}
