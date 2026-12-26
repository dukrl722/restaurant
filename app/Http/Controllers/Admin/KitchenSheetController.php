<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Admin;

use App\Enums\Meal;
use App\Http\Controllers\Controller;
use App\Models\MealSetting;
use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\TimeSlot;
use App\Support\DateLabel;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

class KitchenSheetController extends Controller
{
    public function show(CarbonImmutable $date, Meal $meal): Response
    {
        $reservations = Reservation::query()->active()->with(['items', 'user:id,name'])->where('date', $date->toDateString())->where('meal', $meal)->orderBy('time')->orderBy('id')->get();
        $times        = $reservations->pluck('time')->unique()->values();

        return Inertia::render('Admin/KitchenSheet', [
            'date'      => $date->toDateString(),
            'title'     => $meal->label() . ', ' . DateLabel::format($date, 'long'),
            'printedAt' => DateLabel::format(now(), 'date_time'),
            'warning'   => $this->warning($date, $meal),
            'times'     => $times->map(fn(string $time) => ['time' => $time, 'total' => $reservations->where('time', $time)->sum('quantity')]),
            'total'     => $reservations->sum('quantity'),
            'dishes'    => $reservations->flatMap(fn(Reservation $r) => $r->items->map(fn(ReservationItem $item) => ['name' => $item->dish_name, 'time' => $r->time, 'quantity' => $item->quantity]))
                ->groupBy('name')->sortKeys()->map(fn($items, string $name) => [
                    'name'       => $name,
                    'quantities' => $times->map(fn(string $time) => $items->where('time', $time)->sum('quantity')),
                    'total'      => $items->sum('quantity'),
                ])->values(),
            'notes' => $reservations->filter(fn(Reservation $r) => filled($r->notes))
                ->map(fn(Reservation $r) => ['id' => $r->id, 'time' => $r->time, 'customer' => $r->user->name, 'items' => $r->summary(), 'notes' => $r->notes])->values(),
        ]);
    }

    private function warning(CarbonImmutable $day, Meal $meal): ?string
    {
        $setting = MealSetting::query()->where('meal', $meal)->firstOrFail();

        if (!$setting->isLateFor($day)) {
            return __('The numbers may still change: the deadline is :time on the day.', ['time' => $setting->deadline]);
        }

        $last = TimeSlot::query()->where('meal', $meal)->max('time');

        if (!$last || !$day->setTimeFromTimeString($last)->isFuture()) {
            return null;
        }

        return __('The deadline has passed, but late reservations can still come in.');
    }
}
