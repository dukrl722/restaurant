<?php

declare(strict_types = 1);

namespace App\Actions\Reservations;

use App\Enums\Meal;
use App\Models\Dish;
use Illuminate\Validation\ValidationException;

class ResolveOrderedDish
{
    /** @return array{dish_id: int, dish_name: string, quantity: int} */
    public function handle(string $day, Meal $meal, int $dishId): array
    {
        $dish = Dish::query()->where('date', $day)->where('meal', $meal)->find($dishId);

        if ($dish === null) {
            throw ValidationException::withMessages(['reservation' => __('The menu has changed. Choose the dish again.')]);
        }

        return ['dish_id' => $dish->id, 'dish_name' => $dish->name, 'quantity' => 1];
    }
}
