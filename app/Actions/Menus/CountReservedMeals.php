<?php

declare(strict_types = 1);

namespace App\Actions\Menus;

use App\Models\Reservation;

class CountReservedMeals
{
    public function handle(string $date): int
    {
        return (int) Reservation::query()->active()->where('date', $date)->sum('quantity');
    }
}
