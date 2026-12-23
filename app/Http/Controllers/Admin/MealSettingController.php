<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Meal;
use App\Http\Controllers\Controller;
use App\Models\AlertSetting;
use App\Models\MealSetting;
use App\Models\TimeSlot;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class MealSettingController extends Controller
{
    public function edit(): Response
    {
        $alerts = AlertSetting::current();
        $settings = MealSetting::all()->keyBy(fn (MealSetting $setting) => $setting->meal->value);

        return Inertia::render('Admin/MealSettings', [
            'alerts' => ['low_balance' => Money::toReais($alerts->low_balance_cents), 'reminder_hours' => $alerts->reminder_hours],
            'meals' => collect(Meal::cases())->map(fn (Meal $meal) => [
                'key' => $meal->value,
                'name' => $meal->label(),
                'price' => Money::toReais($settings[$meal->value]->price_cents),
                'deadline' => $settings[$meal->value]->deadline,
                'late_fee' => Money::toReais($settings[$meal->value]->late_fee_cents),
                'slots' => TimeSlot::where('meal', $meal)->orderBy('time')->get(['time', 'seats']),
            ]),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = [
            'alerts.low_balance' => ['required', 'string', 'regex:'.Money::PATTERN],
            'alerts.reminder_hours' => ['required', 'integer', 'min:1', 'max:6'],
        ];
        foreach (Meal::cases() as $meal) {
            $rules["meals.{$meal->value}.price"] = ['required', 'string', 'regex:'.Money::PATTERN, 'not_regex:/^0+([.,]0+)?$/'];
            $rules["meals.{$meal->value}.deadline"] = ['required', 'date_format:H:i'];
            $rules["meals.{$meal->value}.late_fee"] = ['required', 'string', 'regex:'.Money::PATTERN];
            $rules["meals.{$meal->value}.slots"] = ['required', 'array', 'max:20'];
            $rules["meals.{$meal->value}.slots.*.time"] = ['required', 'date_format:H:i', 'distinct'];
            $rules["meals.{$meal->value}.slots.*.seats"] = ['required', 'integer', 'min:0', 'max:1000'];
        }

        $data = $request->validate($rules, [
            'alerts.low_balance.regex' => 'Informe um valor como 30,00, ou 0 para não avisar.',
            'alerts.reminder_hours.*' => 'Escolha de 1 a 6 horas.',
            'meals.*.price.regex' => 'Informe um valor como 22,00.',
            'meals.*.price.not_regex' => 'O preço precisa ser maior que zero.',
            'meals.*.slots.required' => 'Inclua pelo menos um horário.',
            'meals.*.late_fee.regex' => 'Informe um valor como 8,00, ou 0 para não cobrar.',
        ]);

        DB::transaction(function () use ($data): void {
            AlertSetting::current()->update([
                'low_balance_cents' => Money::toCents($data['alerts']['low_balance']),
                'reminder_hours' => $data['alerts']['reminder_hours'],
            ]);

            foreach (Meal::cases() as $meal) {
                $values = $data['meals'][$meal->value];
                MealSetting::where('meal', $meal)->lockForUpdate()->firstOrFail()->update([
                    'price_cents' => Money::toCents($values['price']),
                    'deadline' => $values['deadline'],
                    'late_fee_cents' => Money::toCents($values['late_fee']),
                ]);

                TimeSlot::where('meal', $meal)->whereNotIn('time', array_column($values['slots'], 'time'))->delete();
                foreach ($values['slots'] as $slot) {
                    TimeSlot::updateOrCreate(['meal' => $meal, 'time' => $slot['time']], ['seats' => $slot['seats']]);
                }
            }
        });

        return back()->with('status', 'Preços e horários salvos.');
    }
}
