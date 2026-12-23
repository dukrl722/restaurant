<?php

declare(strict_types = 1);

namespace Database\Factories;

use App\Models\Reservation;
use App\Models\ReservationItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ReservationItem> */
class ReservationItemFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['reservation_id' => Reservation::factory(), 'dish_name' => fake()->randomElement(['Frango grelhado', 'Carne de panela', 'Peixe ao forno', 'Risoto de abóbora', 'Lasanha de berinjela']), 'quantity' => 1];
    }

    public function rated(): static
    {
        return $this->state(['rating' => fake()->numberBetween(1, 5), 'comment' => fake()->sentence()]);
    }
}
