<?php

namespace App\Services;

use App\Enums\Meal;
use App\Models\Dish;
use App\Models\MealSetting;
use App\Models\Reservation;
use App\Models\TimeSlot;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** O que o cliente pode escolher em um dia. As vagas são conferidas de novo ao reservar. */
class Availability
{
    /**
     * @param  Collection<string, MealSetting>  $settings  Por refeição.
     * @param  Collection<int, Reservation>  $upcoming  Reservas ativas do cliente.
     * @return list<array<string, mixed>>
     */
    public function meals(CarbonImmutable $day, Collection $settings, Collection $upcoming): array
    {
        $key = $day->toDateString();
        $dishes = Dish::where('date', $key)->orderBy('position')->orderBy('id')->get()->groupBy(fn (Dish $dish) => $dish->meal->value);
        $slots = TimeSlot::orderBy('time')->get()->groupBy(fn (TimeSlot $slot) => $slot->meal->value);
        $taken = Reservation::active()->where('date', $key)->groupBy('meal', 'time')->selectRaw('meal, time, sum(quantity) as total')->get()
            ->mapWithKeys(fn (Reservation $r) => [$r->meal->value.$r->time => (int) $r->total]);

        return array_map(function (Meal $meal) use ($day, $key, $settings, $dishes, $slots, $taken, $upcoming) {
            $setting = $settings[$meal->value];
            $late = $setting->isLateFor($day);

            return [
                'key' => $meal->value,
                'name' => $meal->label(),
                'deadline' => $setting->deadline,
                'late' => $late,
                'lateFee' => $setting->late_fee_cents,
                'price' => $setting->price_cents + ($late ? $setting->late_fee_cents : 0),
                'reserved' => $upcoming->contains(fn (Reservation $r) => $r->meal === $meal && $r->date->toDateString() === $key),
                'dishes' => ($dishes[$meal->value] ?? collect())->map->only('id', 'name', 'description')->values(),
                'slots' => ($slots[$meal->value] ?? collect())
                    ->filter(fn (TimeSlot $slot) => $day->setTimeFromTimeString($slot->time)->isFuture())
                    ->map(fn (TimeSlot $slot) => ['time' => $slot->time, 'left' => max(0, $slot->seats - ($taken[$meal->value.$slot->time] ?? 0))])->values(),
            ];
        }, Meal::cases());
    }
}
