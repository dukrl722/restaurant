<?php

declare(strict_types = 1);

namespace Database\Factories;

use App\Models\CreditSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CreditSetting> */
class CreditSettingFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['instructions' => fake()->sentence()];
    }
}
