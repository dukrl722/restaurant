<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Admin;

use App\Actions\Settings\UpdateMealSettings;
use App\Enums\CustomerCategory;
use App\Enums\Meal;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateMealSettingsRequest;
use App\Models\AlertSetting;
use App\Models\MealSetting;
use App\Models\TimeSlot;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class MealSettingController extends Controller
{
    public function edit(): Response
    {
        $alerts   = AlertSetting::current();
        $settings = MealSetting::byMeal();

        return Inertia::render('Admin/MealSettings', [
            'categories' => CustomerCategory::options(),
            'alerts'     => ['low_balance' => Money::toReais($alerts->low_balance_cents), 'reminder_hours' => $alerts->reminder_hours],
            'meals'      => array_map(fn(Meal $meal): array => [
                'key'       => $meal->value,
                'name'      => $meal->label(),
                'prices'    => array_map(Money::toReais(...), $settings[$meal->value]->prices_cents),
                'deadline'  => $settings[$meal->value]->deadline,
                'late_fees' => array_map(Money::toReais(...), $settings[$meal->value]->late_fees_cents),
                'slots'     => TimeSlot::query()->where('meal', $meal)->orderBy('time')->get(['time', 'seats']),
            ], Meal::cases()),
        ]);
    }

    public function update(UpdateMealSettingsRequest $request, UpdateMealSettings $updateMealSettings): RedirectResponse
    {
        $updateMealSettings->handle($request->validated('alerts'), $request->validated('meals'));

        return back()->with('status', __('Prices and times saved.'));
    }
}
