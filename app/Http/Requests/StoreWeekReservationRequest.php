<?php

declare(strict_types = 1);

namespace App\Http\Requests;

use App\Enums\Meal;
use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWeekReservationRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'notes'            => ['nullable', 'string', 'max:255'],
            'total'            => ['required', 'integer'],
            'orders'           => ['required', 'array', 'list', 'max:' . (Reservation::MAX_DAYS_AHEAD + 1) * count(Meal::cases())],
            'orders.*.date'    => ['required', 'date_format:Y-m-d'],
            'orders.*.meal'    => ['required', Rule::enum(Meal::class)],
            'orders.*.time'    => ['required', 'date_format:H:i'],
            'orders.*.dish_id' => ['required', 'integer'],
        ];
    }

    /** @return list<array{date: CarbonImmutable, meal: Meal, time: string, quantities: array<int, int>}> */
    public function toData(): array
    {
        return array_values($this->collect('orders')->map(fn(array $order): array => [
            'date'       => CarbonImmutable::parse($order['date']),
            'meal'       => Meal::from($order['meal']),
            'time'       => (string) $order['time'],
            'quantities' => [(int) $order['dish_id'] => 1],
        ])->all());
    }
}
