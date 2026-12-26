<?php

declare(strict_types = 1);

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password = null;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name'              => fake()->name(),
            'email'             => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password'          => static::$password ??= Hash::make('password'),
            'remember_token'    => Str::random(10),
        ];
    }

    public function attendant(): static
    {
        return $this->state(['role' => Role::Attendant]);
    }

    public function admin(): static
    {
        return $this->state(['role' => Role::Admin]);
    }

    public function inactive(): static
    {
        return $this->state(['active' => false]);
    }

    public function wantingReminder(): static
    {
        return $this->state(['deadline_reminder' => true]);
    }

    public function withBalance(int $cents): static
    {
        return $this->state(['balance_cents' => $cents]);
    }
}
