<?php

declare(strict_types = 1);

namespace Database\Factories;

use App\Enums\Meal;
use App\Models\Reservation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Reservation> */
class ReservationFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'date' => CarbonImmutable::tomorrow()->toDateString(), 'meal' => Meal::Lunch, 'time' => '12:00', 'quantity' => 1, 'unit_price_cents' => 2200, 'late_fee_cents' => 0, 'total_cents' => 2200];
    }

    public function dinner(): static
    {
        return $this->state(['meal' => Meal::Dinner, 'time' => '19:00', 'unit_price_cents' => 2600, 'total_cents' => 2600]);
    }

    public function served(): static
    {
        return $this->state(['served_at' => now()]);
    }

    public function cancelled(): static
    {
        return $this->state(['cancelled_at' => now()]);
    }
}
