<?php

declare(strict_types = 1);

namespace App\Actions\Menus;

use App\Models\Dish;
use App\Models\Reservation;
use App\Models\ReservationItem;

class CountReservedPortions
{
    public function handle(Dish $dish): int
    {
        return (int) ReservationItem::query()->where('dish_id', $dish->id)
            ->whereIn('reservation_id', Reservation::query()->active()->select('id'))->sum('quantity');
    }
}
