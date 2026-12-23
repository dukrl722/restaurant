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
        return ['meal' => Meal::Lunch, 'price_cents' => 2200, 'deadline' => '10:00', 'late_fee_cents' => 800];
    }

    public function dinner(): static
    {
        return $this->state(['meal' => Meal::Dinner, 'price_cents' => 2600, 'deadline' => '16:00']);
    }
}
