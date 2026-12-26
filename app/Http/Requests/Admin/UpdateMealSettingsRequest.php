<?php

declare(strict_types = 1);

namespace App\Http\Requests\Admin;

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
            $rules["meals.{$meal->value}.price"]         = ['required', 'string', 'regex:' . Money::PATTERN, 'not_regex:/^0+([.,]0+)?$/'];
            $rules["meals.{$meal->value}.deadline"]      = ['required', 'date_format:H:i'];
            $rules["meals.{$meal->value}.late_fee"]      = ['required', 'string', 'regex:' . Money::PATTERN];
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
            'alerts.low_balance.regex' => 'Informe um valor como 30,00, ou 0 para não avisar.',
            'alerts.reminder_hours.*'  => 'Escolha de 1 a 6 horas.',
            'meals.*.price.regex'      => 'Informe um valor como 22,00.',
            'meals.*.price.not_regex'  => 'O preço precisa ser maior que zero.',
            'meals.*.slots.required'   => 'Inclua pelo menos um horário.',
            'meals.*.late_fee.regex'   => 'Informe um valor como 8,00, ou 0 para não cobrar.',
        ];
    }
}
