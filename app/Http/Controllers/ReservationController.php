<?php

declare(strict_types = 1);

namespace App\Http\Controllers;

use App\Actions\Reservations\ChangeReservation;
use App\Actions\Reservations\ListMealAvailability;
use App\Actions\Reservations\ReserveMeal;
use App\Enums\Meal;
use App\Http\Requests\StoreReservationRequest;
use App\Http\Requests\UpdateReservationRequest;
use App\Models\Dish;
use App\Models\MealSetting;
use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\User;
use App\Support\DateLabel;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ReservationController extends Controller
{
    public function index(Request $request, #[CurrentUser] User $user, ListMealAvailability $listMealAvailability): Response
    {
        $today = CarbonImmutable::today();
        $range = [$today->toDateString(), $today->addDays(Reservation::MAX_DAYS_AHEAD)->toDateString()];

        /** @var Collection<int, string> $closed */
        $closed    = DB::table('closed_days')->whereBetween('date', $range)->pluck('date');
        $withMenu  = Dish::query()->whereBetween('date', $range)->distinct()->get('date')->map(fn(Dish $dish): string => $dish->date->toDateString())->toBase();
        $days      = $withMenu->merge($closed)->unique()->sort()->values();
        $open      = $days->diff($closed)->values();
        $requested = $request->string('date')->toString();
        $selected  = $open->contains($requested) ? $requested : $open->first();

        $settings = MealSetting::byMeal();
        $upcoming = $user->reservations()->active()->with('items')
            ->where('date', '>=', $today->toDateString())->orderBy('date')->orderBy('time')->get();

        return Inertia::render('Reservations', [
            'maxMeals' => Reservation::MAX_MEALS,
            'date'     => $selected,
            'days'     => $days->map(fn(string $day): array => $this->dayRow(CarbonImmutable::parse($day), $closed->contains($day))),
            'meals'    => $selected ? $listMealAvailability->handle(CarbonImmutable::parse($selected), $upcoming, $user->category) : [],
            'upcoming' => $upcoming->map(fn(Reservation $r): array => [
                'id'        => $r->id,
                'title'     => $r->title(),
                'detail'    => $r->wasLate() ? __(':dishes (late reservation)', ['dishes' => $r->summary()]) : $r->summary(),
                'total'     => $r->total_cents,
                'canCancel' => $r->isOpenForCustomer($settings[$r->meal->value]),
            ]),
        ]);
    }

    public function store(StoreReservationRequest $request, #[CurrentUser] User $user, ReserveMeal $reserveMeal): RedirectResponse
    {
        $date = CarbonImmutable::parse($request->string('date')->toString());
        $reserveMeal->handle($user, $date, Meal::from($request->string('meal')->toString()), $request->string('time')->toString(), $request->toData(), $request->validated('notes'), $request->integer('total'));

        return to_route('reservations.index', ['date' => $date->toDateString()])->with('status', __('Reservation confirmed. The amount was charged to your balance.'));
    }

    public function edit(Reservation $reservation, ListMealAvailability $listMealAvailability): Response | RedirectResponse
    {
        if (!$reservation->isOpenForCustomer(MealSetting::byMeal()[$reservation->meal->value])) {
            return to_route('reservations.index')->withErrors(['reservation' => __('This reservation can no longer be changed.')]);
        }

        return Inertia::render('ReservationEdit', [
            'maxMeals'    => Reservation::MAX_MEALS,
            'reservation' => [
                ...$reservation->only('id', 'time', 'quantity', 'notes'),
                'title'  => $reservation->title(),
                'total'  => $reservation->total_cents,
                'prices' => $reservation->mealPrices(),
                'items'  => $reservation->items->map(fn(ReservationItem $item): array => $item->only('dish_id', 'dish_name', 'quantity')),
            ],
            'meal' => collect($listMealAvailability->handle($reservation->date, collect(), $reservation->user->category))->firstWhere('key', $reservation->meal->value),
        ]);
    }

    public function update(UpdateReservationRequest $request, Reservation $reservation, ChangeReservation $changeReservation): RedirectResponse
    {
        $changed    = $changeReservation->handle($reservation, $request->string('time')->toString(), $request->toData(), $request->validated('notes'), $request->integer('total'));
        $difference = $changed->total_cents - $reservation->total_cents;

        return to_route('reservations.index', ['date' => $reservation->date->toDateString()])->with('status', match (true) {
            $difference > 0 => __('Reservation changed. We charged R$ :amount to your balance.', ['amount' => Money::toReais($difference)]),
            $difference < 0 => __('Reservation changed. We returned R$ :amount to your balance.', ['amount' => Money::toReais(-$difference)]),
            default         => __('Reservation changed.'),
        });
    }

    /** @return array{date: string, week: string, number: string, label: string, closed: bool, tag: string} */
    private function dayRow(CarbonImmutable $day, bool $closed): array
    {
        return [
            'date'   => $day->toDateString(),
            'week'   => ucfirst(DateLabel::format($day, 'weekday')),
            'number' => $day->format('d'),
            'label'  => DateLabel::format($day, 'short'),
            'closed' => $closed,
            'tag'    => match (true) {
                $closed         => __('Closed'),
                $day->isToday() => __('Today'),
                default         => __('Open'),
            },
        ];
    }
}
