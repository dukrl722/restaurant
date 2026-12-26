<?php

declare(strict_types = 1);

namespace App\Http\Requests\Admin;

use App\Enums\CustomerCategory;
use App\Enums\Meal;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMealSettingsRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $rules = [
            'alerts.low_balance'    => ['required', 'string', 'regex:' . Money::PATTERN],
            'alerts.reminder_hours' => ['required', 'integer', 'min:1', 'max:6'],
        ];

        foreach (Meal::cases() as $meal) {
            foreach (CustomerCategory::cases() as $category) {
                $rules["meals.{$meal->value}.prices.{$category->value}"]    = ['required', 'string', 'regex:' . Money::PATTERN, 'not_regex:/^0+([.,]0+)?$/'];
                $rules["meals.{$meal->value}.late_fees.{$category->value}"] = ['required', 'string', 'regex:' . Money::PATTERN];
            }

            $rules["meals.{$meal->value}.deadline"]      = ['required', 'date_format:H:i'];
            $rules["meals.{$meal->value}.slots"]         = ['required', 'array', 'list', 'max:20'];
            $rules["meals.{$meal->value}.slots.*.time"]  = ['required', 'date_format:H:i', 'distinct'];
            $rules["meals.{$meal->value}.slots.*.seats"] = ['required', 'integer', 'min:0', 'max:1000'];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'alerts.low_balance.regex'   => __('Enter an amount like 30,00, or 0 to turn the alert off.'),
            'alerts.reminder_hours.*'    => __('Choose from 1 to 6 hours.'),
            'meals.*.prices.*.regex'     => __('Enter an amount like 22,00.'),
            'meals.*.prices.*.not_regex' => __('The price must be greater than zero.'),
            'meals.*.slots.required'     => __('Add at least one time.'),
            'meals.*.late_fees.*.regex'  => __('Enter an amount like 8,00, or 0 for no charge.'),
        ];
    }
}
