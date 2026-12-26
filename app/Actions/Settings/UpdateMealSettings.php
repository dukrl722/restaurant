<?php

declare(strict_types = 1);

namespace App\Actions\Settings;

use App\Enums\Meal;
use App\Models\AlertSetting;
use App\Models\MealSetting;
use App\Models\TimeSlot;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class UpdateMealSettings
{
    /**
     * @param  array{low_balance: string, reminder_hours: int|string}  $alerts
     * @param  array<string, array{prices: array<string, string>, deadline: string, late_fees: array<string, string>, slots: list<array{time: string, seats: int|string}>}>  $meals
     */
    public function handle(array $alerts, array $meals): void
    {
        DB::transaction(function () use ($alerts, $meals): void {
            AlertSetting::current()->update([
                'low_balance_cents' => Money::toCents($alerts['low_balance']),
                'reminder_hours'    => $alerts['reminder_hours'],
            ]);

            foreach (Meal::cases() as $meal) {
                $values = $meals[$meal->value];
                MealSetting::query()->where('meal', $meal)->lockForUpdate()->firstOrFail()->update([
                    'prices_cents'    => array_map(Money::toCents(...), $values['prices']),
                    'deadline'        => $values['deadline'],
                    'late_fees_cents' => array_map(Money::toCents(...), $values['late_fees']),
                ]);

                TimeSlot::query()->where('meal', $meal)->whereNotIn('time', array_column($values['slots'], 'time'))->delete();

                foreach ($values['slots'] as $slot) {
                    TimeSlot::query()->updateOrCreate(['meal' => $meal, 'time' => $slot['time']], ['seats' => $slot['seats']]);
                }
            }
        });
    }
}
