<?php

declare(strict_types = 1);

namespace App\Http\Requests\Admin;

use App\Enums\Meal;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\RouteParameter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMenuRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(#[RouteParameter('date')] CarbonImmutable $date, #[RouteParameter('meal')] Meal $meal): array
    {
        return [
            'dishes'               => ['present', 'array', 'list', 'max:20'],
            'dishes.*.id'          => ['nullable', 'integer', 'distinct', Rule::exists('dishes', 'id')->where('date', $date->toDateString())->where('meal', $meal->value)],
            'dishes.*.name'        => ['required', 'string', 'max:120', 'distinct:ignore_case'],
            'dishes.*.description' => ['nullable', 'string', 'max:255'],
        ];
    }
}
