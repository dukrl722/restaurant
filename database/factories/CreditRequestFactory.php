<?php

declare(strict_types = 1);

namespace Database\Factories;

use App\Enums\CreditRequestStatus;
use App\Models\CreditRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CreditRequest> */
class CreditRequestFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'amount_cents' => fake()->numberBetween(20, 200) * 100];
    }

    public function approved(): static
    {
        return $this->state(['status' => CreditRequestStatus::Approved, 'decided_at' => now()]);
    }

    public function rejected(): static
    {
        return $this->state(['status' => CreditRequestStatus::Rejected, 'reason' => fake()->sentence(), 'decided_at' => now()]);
    }
}
