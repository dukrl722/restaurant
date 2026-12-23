<?php

declare(strict_types = 1);

namespace Database\Factories;

use App\Enums\Meal;
use App\Models\TimeSlot;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TimeSlot> */
class TimeSlotFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['meal' => Meal::Lunch, 'time' => '12:00', 'seats' => 30];
    }

    public function dinner(): static
    {
        return $this->state(['meal' => Meal::Dinner, 'time' => '19:00']);
    }
}
