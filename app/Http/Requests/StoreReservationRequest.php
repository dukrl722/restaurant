<?php

declare(strict_types = 1);

namespace App\Http\Requests;

use App\Enums\Meal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReservationRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'date'    => ['required', 'date_format:Y-m-d'],
            'meal'    => ['required', Rule::enum(Meal::class)],
            'time'    => ['required', 'date_format:H:i'],
            'notes'   => ['nullable', 'string', 'max:255'],
            'total'   => ['required', 'integer'],
            'dish_id' => ['required', 'integer'],
        ];
    }
}
