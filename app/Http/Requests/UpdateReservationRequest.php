<?php

declare(strict_types = 1);

namespace App\Http\Requests;

use App\Models\Reservation;
use Illuminate\Foundation\Http\FormRequest;

class UpdateReservationRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'time'             => ['required', 'date_format:H:i'],
            'notes'            => ['nullable', 'string', 'max:255'],
            'total'            => ['required', 'integer'],
            'items'            => ['required', 'array', 'max:' . Reservation::MAX_MEALS],
            'items.*.dish_id'  => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:' . Reservation::MAX_MEALS],
        ];
    }

    /** @return array<int, int> */
    public function toData(): array
    {
        return $this->collect('items')->mapWithKeys(fn(array $item): array => [(int) $item['dish_id'] => (int) $item['quantity']])->all();
    }
}
