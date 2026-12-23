<?php

declare(strict_types = 1);

namespace Database\Factories;

use App\Models\AlertSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AlertSetting> */
class AlertSettingFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['low_balance_cents' => 3000, 'reminder_hours' => 2];
    }
}
