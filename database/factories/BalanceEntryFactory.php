<?php

declare(strict_types = 1);

namespace Database\Factories;

use App\Enums\EntryType;
use App\Models\BalanceEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BalanceEntry> */
class BalanceEntryFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'type' => EntryType::Credit, 'amount_cents' => 5000, 'balance_after_cents' => 5000, 'title' => 'Créditos adicionados'];
    }

    public function withdrawal(): static
    {
        return $this->state(['type' => EntryType::Adjustment, 'amount_cents' => -1000, 'title' => 'Créditos retirados']);
    }
}
