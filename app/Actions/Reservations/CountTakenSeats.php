<?php

declare(strict_types = 1);

namespace App\Actions\Reservations;

use App\Enums\Meal;
use App\Models\Reservation;

class CountTakenSeats
{
    public function handle(string $day, Meal $meal, string $time): int
    {
        return (int) Reservation::query()->active()->where('date', $day)->where('meal', $meal)->where('time', $time)->sum('quantity');
    }
}
