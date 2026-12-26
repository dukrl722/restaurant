<?php

declare(strict_types = 1);

namespace Database\Factories;

use App\Enums\Meal;
use App\Models\MealSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MealSetting> */
class MealSettingFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['meal' => Meal::Lunch, 'prices_cents' => ['student' => 2200, 'employee' => 2200, 'visitor' => 2200], 'deadline' => '10:00', 'late_fees_cents' => ['student' => 800, 'employee' => 800, 'visitor' => 800]];
    }

    public function dinner(): static
    {
        return $this->state(['meal' => Meal::Dinner, 'prices_cents' => ['student' => 2600, 'employee' => 2600, 'visitor' => 2600], 'deadline' => '16:00']);
    }
}
