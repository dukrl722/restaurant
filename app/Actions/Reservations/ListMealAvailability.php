<?php

declare(strict_types = 1);

namespace App\Actions\Reservations;

use App\Enums\CustomerCategory;
use App\Enums\Meal;
use App\Models\Dish;
use App\Models\MealSetting;
use App\Models\Reservation;
use App\Models\TimeSlot;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class ListMealAvailability
{
    /**
     * @param  Collection<int, Reservation>  $upcoming
     * @return list<array{key: string, name: string, deadline: string, late: bool, lateFee: int, price: int, reserved: bool, dishes: list<array{id: int, name: string, description: string|null}>, slots: list<array{time: string, left: int}>}>
     */
    public function handle(CarbonImmutable $day, Collection $upcoming, CustomerCategory $category): array
    {
        $date         = $day->toDateString();
        $settings     = MealSetting::byMeal();
        $dishes       = Dish::query()->where('date', $date)->orderBy('position')->orderBy('id')->get();
        $slots        = TimeSlot::query()->orderBy('time')->get();
        $reservations = Reservation::query()->active()->where('date', $date)->get(['id', 'meal', 'time', 'quantity']);

        return array_map(function (Meal $meal) use ($day, $date, $settings, $dishes, $slots, $reservations, $upcoming, $category): array {
            $setting = $settings[$meal->value];
            $late    = $setting->isLateFor($day);

            return [
                'key'      => $meal->value,
                'name'     => $meal->label(),
                'deadline' => $setting->deadline,
                'late'     => $late,
                'lateFee'  => $setting->lateFeeFor($category),
                'price'    => $setting->priceFor($category) + ($late ? $setting->lateFeeFor($category) : 0),
                'reserved' => $upcoming->contains(fn(Reservation $r): bool => $r->meal === $meal && $r->date->toDateString() === $date),
                'dishes'   => array_values($dishes->where('meal', $meal)->map(fn(Dish $dish): array => ['id' => $dish->id, 'name' => $dish->name, 'description' => $dish->description])->all()),
                'slots'    => array_values($slots->where('meal', $meal)
                    ->filter(fn(TimeSlot $slot): bool => $day->setTimeFromTimeString($slot->time)->isFuture())
                    ->map(fn(TimeSlot $slot): array => ['time' => $slot->time, 'left' => max(0, $slot->seats - (int) $reservations->where('meal', $meal)->where('time', $slot->time)->sum('quantity'))])->all()),
            ];
        }, Meal::cases());
    }
}
