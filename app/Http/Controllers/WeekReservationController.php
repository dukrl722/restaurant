<?php

namespace App\Http\Controllers;

use App\Enums\Meal;
use App\Models\Dish;
use App\Models\MealSetting;
use App\Services\Availability;
use App\Services\Booking;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Vários dias em uma confirmação, com uma refeição por pedido. */
class WeekReservationController extends Controller
{
    public function create(Request $request, Availability $availability): Response
    {
        $today = CarbonImmutable::today();
        $range = [$today->toDateString(), $today->addDays(Booking::MAX_DAYS_AHEAD)->toDateString()];

        $settings = MealSetting::all()->keyBy(fn (MealSetting $setting) => $setting->meal->value);
        $upcoming = $request->user()->reservations()->active()->whereBetween('date', $range)->get();
        $days = Dish::whereBetween('date', $range)->distinct()->orderBy('date')->pluck('date')->map->toDateString()
            ->diff(DB::table('closed_days')->whereBetween('date', $range)->pluck('date'))->values();

        return Inertia::render('ReservationsWeek', [
            'days' => $days->map(function (string $date) use ($availability, $settings, $upcoming) {
                $day = CarbonImmutable::parse($date);

                return [
                    'date' => $date,
                    'label' => $day->locale('pt_BR')->isoFormat('ddd').' '.$day->format('d/m'),
                    'meals' => $availability->meals($day, $settings, $upcoming),
                ];
            }),
        ]);
    }

    public function store(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:255'],
            'total' => ['required', 'integer'],
            'orders' => ['required', 'array', 'list', 'max:'.(Booking::MAX_DAYS_AHEAD + 1) * count(Meal::cases())],
            'orders.*.date' => ['required', 'date_format:Y-m-d'],
            'orders.*.meal' => ['required', Rule::enum(Meal::class)],
            'orders.*.time' => ['required', 'date_format:H:i'],
            'orders.*.dish_id' => ['required', 'integer'],
        ]);

        $reservations = $booking->reserveMany($request->user(), array_map(fn (array $order) => [
            'date' => CarbonImmutable::parse($order['date']),
            'meal' => Meal::from($order['meal']),
            'time' => $order['time'],
            'quantities' => [(int) $order['dish_id'] => 1],
        ], $data['orders']), $data['notes'] ?? null, (int) $data['total']);

        $count = count($reservations);

        return redirect()->route('reservations')->with('status', ($count === 1 ? 'Reserva confirmada.' : "{$count} reservas confirmadas.").' O valor foi descontado do seu saldo.');
    }
}
