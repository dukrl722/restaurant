<?php

declare(strict_types = 1);

namespace App\Actions\Reservations;

use App\Enums\Meal;
use App\Models\Reservation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class ReserveMeal
{
    public function __construct(private readonly ReserveMeals $reserveMeals) {}

    /** @param  array<int, int>  $quantities */
    public function handle(User $user, CarbonImmutable $date, Meal $meal, string $time, array $quantities, ?string $notes, int $expectedTotal): Reservation
    {
        try {
            return $this->reserveMeals->handle($user, [['date' => $date, 'meal' => $meal, 'time' => $time, 'quantities' => $quantities]], $notes, $expectedTotal)[0];
        } catch (ValidationException $e) {
            $messages = $e->errors()['orders.0'] ?? null;

            throw $messages ? ValidationException::withMessages(['reservation' => $messages]) : $e;
        }
    }
}
