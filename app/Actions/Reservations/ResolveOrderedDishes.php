<?php

declare(strict_types = 1);

namespace App\Actions\Reservations;

use App\Enums\Meal;
use App\Models\Dish;
use App\Models\Reservation;
use Illuminate\Validation\ValidationException;

class ResolveOrderedDishes
{
    /**
     * @param  array<int, int>  $quantities
     * @return list<array{dish_id: int, dish_name: string, quantity: int}>
     */
    public function handle(string $day, Meal $meal, array $quantities): array
    {
        if (array_sum($quantities) > Reservation::MAX_MEALS) {
            throw ValidationException::withMessages(['reservation' => __('Up to :max meals are allowed per reservation.', ['max' => Reservation::MAX_MEALS])]);
        }

        $dishes = Dish::query()->where('date', $day)->where('meal', $meal)->whereIn('id', array_keys($quantities))->orderBy('position')->get();

        if ($dishes->count() !== count($quantities)) {
            throw ValidationException::withMessages(['reservation' => __('The menu has changed. Choose the dishes again.')]);
        }

        return array_values($dishes->map(fn(Dish $dish): array => ['dish_id' => $dish->id, 'dish_name' => $dish->name, 'quantity' => $quantities[$dish->id]])->all());
    }
}
