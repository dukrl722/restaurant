<?php

declare(strict_types = 1);

namespace Database\Factories;

use App\Enums\Meal;
use App\Models\Dish;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Dish> */
class DishFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['date' => CarbonImmutable::tomorrow()->toDateString(), 'meal' => Meal::Lunch, 'name' => fake()->randomElement(['Frango grelhado', 'Carne de panela', 'Peixe ao forno', 'Risoto de abóbora', 'Lasanha de berinjela']), 'description' => 'Arroz, feijão e salada', 'position' => 0];
    }

    public function dinner(): static
    {
        return $this->state(['meal' => Meal::Dinner]);
    }
}
