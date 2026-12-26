<?php

declare(strict_types = 1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateReservationRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'time'    => ['required', 'date_format:H:i'],
            'notes'   => ['nullable', 'string', 'max:255'],
            'dish_id' => ['required', 'integer'],
        ];
    }
}
