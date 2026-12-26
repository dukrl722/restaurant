<?php

declare(strict_types = 1);

namespace App\Http\Controllers;

use App\Actions\Reservations\ListMealAvailability;
use App\Actions\Reservations\ReserveMeals;
use App\Http\Requests\StoreWeekReservationRequest;
use App\Models\Dish;
use App\Models\Reservation;
use App\Models\User;
use App\Support\DateLabel;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class WeekReservationController extends Controller
{
    public function create(#[CurrentUser] User $user, ListMealAvailability $listMealAvailability): Response
    {
        $today = CarbonImmutable::today();
        $range = [$today->toDateString(), $today->addDays(Reservation::MAX_DAYS_AHEAD)->toDateString()];

        $upcoming = $user->reservations()->active()->whereBetween('date', $range)->get();
        $days     = Dish::query()->whereBetween('date', $range)
            ->whereNotIn('date', DB::table('closed_days')->select('date'))
            ->distinct()->orderBy('date')->get('date');

        return Inertia::render('ReservationsWeek', [
            'days' => $days->map(fn(Dish $dish): array => [
                'date'  => $dish->date->toDateString(),
                'label' => DateLabel::format($dish->date, 'short'),
                'meals' => $listMealAvailability->handle($dish->date, $upcoming, $user->category),
            ]),
        ]);
    }

    public function store(StoreWeekReservationRequest $request, #[CurrentUser] User $user, ReserveMeals $reserveMeals): RedirectResponse
    {
        $count = count($reserveMeals->handle($user, $request->toData(), $request->validated('notes'), $request->integer('total')));

        return to_route('reservations.index')->with('status', trans_choice('Reservation confirmed. The amount was charged to your balance.|:count reservations confirmed. The amount was charged to your balance.', $count));
    }
}
