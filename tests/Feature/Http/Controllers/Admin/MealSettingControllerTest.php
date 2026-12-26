<?php

declare(strict_types = 1);

use App\Models\TimeSlot;
use App\Models\User;

beforeEach(function (): void {
    $this->actingAs(User::factory()->admin()->create());
    $this->data = [
        'alerts' => ['low_balance' => '40', 'reminder_hours' => 3],
        'meals'  => [
            'lunch'  => ['price' => '23,90', 'deadline' => '09:30', 'late_fee' => '0', 'slots' => [['time' => '12:00', 'seats' => 10], ['time' => '12:45', 'seats' => 5]]],
            'dinner' => ['price' => '28', 'deadline' => '15:00', 'late_fee' => '7,5', 'slots' => [['time' => '19:00', 'seats' => 8]]],
        ],
    ];
});

test('prices, deadlines, late fee, seats and alerts are saved', function (): void {
    $this->put(route('admin.settings.update'), $this->data)->assertSessionHasNoErrors();

    $this->assertDatabaseHas('meal_settings', ['meal' => 'lunch', 'price_cents' => 2390, 'deadline' => '09:30', 'late_fee_cents' => 0]);
    $this->assertDatabaseHas('meal_settings', ['meal' => 'dinner', 'price_cents' => 2800, 'late_fee_cents' => 750]);
    $this->assertDatabaseHas('alert_settings', ['low_balance_cents' => 4000, 'reminder_hours' => 3]);
    expect(TimeSlot::query()->where('meal', 'lunch')->orderBy('time')->pluck('seats', 'time')->all())->toBe(['12:00' => 10, '12:45' => 5]);
});

test('invalid settings are rejected', function (): void {
    foreach (['slots' => [], 'price' => '0,00', 'deadline' => '25:00', 'late_fee' => '-1'] as $field => $value) {
        $bad                           = $this->data;
        $bad['meals']['lunch'][$field] = $value;
        $this->put(route('admin.settings.update'), $bad)->assertSessionHasErrors("meals.lunch.{$field}");
    }

    $this->put(route('admin.settings.update'), ['alerts' => ['low_balance' => 'x', 'reminder_hours' => 7]] + $this->data)->assertSessionHasErrors(['alerts.low_balance', 'alerts.reminder_hours']);
    $this->assertDatabaseMissing('meal_settings', ['price_cents' => 2390]);
});
