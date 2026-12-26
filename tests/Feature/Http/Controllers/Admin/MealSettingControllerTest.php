<?php

declare(strict_types = 1);

use App\Models\MealSetting;
use App\Models\TimeSlot;
use App\Models\User;

beforeEach(function (): void {
    $this->actingAs(User::factory()->admin()->create());
    $this->data = [
        'alerts' => ['low_balance' => '40', 'reminder_hours' => 3],
        'meals'  => [
            'lunch'  => ['prices' => ['student' => '5', 'employee' => '12,50', 'visitor' => '23,90'], 'deadline' => '09:30', 'late_fees' => ['student' => '0', 'employee' => '0', 'visitor' => '0'], 'slots' => [['time' => '12:00', 'seats' => 10], ['time' => '12:45', 'seats' => 5]]],
            'dinner' => ['prices' => ['student' => '6', 'employee' => '14', 'visitor' => '28'], 'deadline' => '15:00', 'late_fees' => ['student' => '0', 'employee' => '3', 'visitor' => '7,5'], 'slots' => [['time' => '19:00', 'seats' => 8]]],
        ],
    ];
});

test('prices, deadlines, late fee, seats and alerts are saved', function (): void {
    $this->put(route('admin.settings.update'), $this->data)->assertSessionHasNoErrors();

    $this->assertDatabaseHas('meal_settings', ['meal' => 'lunch', 'deadline' => '09:30']);
    expect(MealSetting::byMeal()['lunch']->prices_cents)->toEqual(['student' => 500, 'employee' => 1250, 'visitor' => 2390])
        ->and(MealSetting::byMeal()['dinner']->prices_cents)->toEqual(['student' => 600, 'employee' => 1400, 'visitor' => 2800])
        ->and(MealSetting::byMeal()['dinner']->late_fees_cents)->toEqual(['student' => 0, 'employee' => 300, 'visitor' => 750]);
    $this->assertDatabaseHas('alert_settings', ['low_balance_cents' => 4000, 'reminder_hours' => 3]);
    expect(TimeSlot::query()->where('meal', 'lunch')->orderBy('time')->pluck('seats', 'time')->all())->toBe(['12:00' => 10, '12:45' => 5]);
});

test('invalid settings are rejected', function (): void {
    foreach (['slots' => [], 'deadline' => '25:00'] as $field => $value) {
        $bad                           = $this->data;
        $bad['meals']['lunch'][$field] = $value;
        $this->put(route('admin.settings.update'), $bad)->assertSessionHasErrors("meals.lunch.{$field}");
    }

    foreach (['student', 'employee', 'visitor'] as $category) {
        $bad                                         = $this->data;
        $bad['meals']['dinner']['prices'][$category] = '0,00';
        $this->put(route('admin.settings.update'), $bad)->assertSessionHasErrors("meals.dinner.prices.{$category}");

        $bad                                            = $this->data;
        $bad['meals']['dinner']['late_fees'][$category] = '-1';
        $this->put(route('admin.settings.update'), $bad)->assertSessionHasErrors("meals.dinner.late_fees.{$category}");
    }

    $this->put(route('admin.settings.update'), ['alerts' => ['low_balance' => 'x', 'reminder_hours' => 7]] + $this->data)->assertSessionHasErrors(['alerts.low_balance', 'alerts.reminder_hours']);
    $this->assertDatabaseMissing('meal_settings', ['deadline' => '09:30']);
});
