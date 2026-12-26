<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Admin;

use App\Actions\Menus\CountReservedMeals;
use App\Actions\Menus\CountReservedPortions;
use App\Actions\Menus\PublishMenu;
use App\Enums\Meal;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateMenuRequest;
use App\Models\Dish;
use App\Support\DateLabel;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class MenuController extends Controller
{
    public function edit(CountReservedMeals $countReservedMeals, CountReservedPortions $countReservedPortions, ?CarbonImmutable $date = null, Meal $meal = Meal::Lunch): Response
    {
        $day    = $date ?? CarbonImmutable::today();
        $monday = $day->startOfWeek(CarbonImmutable::MONDAY);
        $week   = [$monday->toDateString(), $monday->addDays(6)->toDateString()];

        $closed = DB::table('closed_days')->whereBetween('date', $week)->pluck('date');
        $filled = Dish::query()->whereBetween('date', $week)->distinct()->get('date')->map(fn(Dish $dish): string => $dish->date->toDateString());

        return Inertia::render('Admin/Menu', [
            'date'         => $day->toDateString(),
            'dateLabel'    => DateLabel::format($day, 'long'),
            'meal'         => $meal->value,
            'meals'        => array_map(fn(Meal $m): array => ['key' => $m->value, 'name' => $m->label()], Meal::cases()),
            'previousWeek' => $monday->subWeek()->toDateString(),
            'nextWeek'     => $monday->addWeek()->toDateString(),
            'days'         => array_map(function (int $offset) use ($monday, $closed, $filled): array {
                $weekDay = $monday->addDays($offset);
                $key     = $weekDay->toDateString();

                return [
                    'date'   => $key,
                    'week'   => ucfirst(DateLabel::format($weekDay, 'weekday')),
                    'number' => $weekDay->format('d'),
                    'tag'    => match (true) {
                        $closed->contains($key) => __('Closed'),
                        $filled->contains($key) => __('Menu set'),
                        default                 => __('No menu'),
                    },
                ];
            }, range(0, 6)),
            'closed'   => $closed->contains($day->toDateString()),
            'editable' => !$day->isBefore(CarbonImmutable::today()),
            'dishes'   => Dish::query()->where('date', $day->toDateString())->where('meal', $meal)
                ->orderBy('position')->orderBy('id')->get(['id', 'name', 'description'])
                ->map(fn(Dish $dish): array => [...$dish->only('id', 'name', 'description'), 'reserved' => $countReservedPortions->handle($dish)]),
            'dayReserved' => $countReservedMeals->handle($day->toDateString()),
        ]);
    }

    public function update(UpdateMenuRequest $request, CarbonImmutable $date, Meal $meal, PublishMenu $publishMenu): RedirectResponse
    {
        $publishMenu->handle($date->toDateString(), $meal, $request->validated('dishes'));

        return back()->with('status', __('Menu published.'));
    }
}
