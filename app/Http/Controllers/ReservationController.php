<?php

namespace App\Http\Controllers;

use App\Enums\Meal;
use App\Models\Dish;
use App\Models\MealSetting;
use App\Models\Reservation;
use App\Services\Availability;
use App\Services\Booking;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ReservationController extends Controller
{
    private const RULES = [
        'time' => ['required', 'date_format:H:i'],
        'notes' => ['nullable', 'string', 'max:255'],
        'total' => ['required', 'integer'],
        'items' => ['required', 'array', 'max:'.Booking::MAX_MEALS],
        'items.*.dish_id' => ['required', 'integer', 'distinct'],
        'items.*.quantity' => ['required', 'integer', 'min:1', 'max:'.Booking::MAX_MEALS],
    ];

    public function index(Request $request, Availability $availability, ?string $date = null): Response
    {
        $today = CarbonImmutable::today();
        $range = [$today->toDateString(), $today->addDays(Booking::MAX_DAYS_AHEAD)->toDateString()];

        $closed = DB::table('closed_days')->whereBetween('date', $range)->pluck('date');
        $withMenu = Dish::whereBetween('date', $range)->distinct()->pluck('date')->map->toDateString();
        $days = $withMenu->merge($closed)->unique()->sort()->values();
        $open = $days->diff($closed)->values();
        $selected = $open->contains($date) ? $date : $open->first();

        $settings = MealSetting::all()->keyBy(fn (MealSetting $setting) => $setting->meal->value);
        $upcoming = $request->user()->reservations()->active()->with('items')
            ->where('date', '>=', $today->toDateString())->orderBy('date')->orderBy('time')->get();

        return Inertia::render('Reservations', [
            'maxMeals' => Booking::MAX_MEALS,
            'date' => $selected,
            'days' => $days->map(function (string $day) use ($closed, $today) {
                $d = CarbonImmutable::parse($day);

                return [
                    'date' => $day,
                    'week' => ucfirst(rtrim($d->locale('pt_BR')->isoFormat('ddd'), '.')),
                    'number' => $d->format('d'),
                    'label' => mb_strtolower(rtrim($d->locale('pt_BR')->isoFormat('ddd'), '.')).' '.$d->format('d/m'),
                    'closed' => $closed->contains($day),
                    'tag' => $closed->contains($day) ? 'Fechado' : ($d->equalTo($today) ? 'Hoje' : 'Aberto'),
                ];
            }),
            'meals' => $selected ? $availability->meals(CarbonImmutable::parse($selected), $settings, $upcoming) : [],
            'upcoming' => $upcoming->map(fn (Reservation $r) => [
                'id' => $r->id,
                'title' => $r->title(),
                'detail' => $r->summary().($r->wasLate() ? ' (fora do prazo)' : ''),
                'canCancel' => $r->canBeCancelled($settings[$r->meal->value]),
            ]),
        ]);
    }

    public function store(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'meal' => ['required', Rule::enum(Meal::class)],
            ...self::RULES,
        ]);
        $quantities = $this->quantities($data['items']);

        $booking->reserve($request->user(), CarbonImmutable::parse($data['date']), Meal::from($data['meal']), $data['time'], $quantities, $data['notes'] ?? null, (int) $data['total']);

        return redirect()->route('reservations', $data['date'])->with('status', 'Reserva confirmada. O valor foi descontado do seu saldo.');
    }

    public function edit(Request $request, Reservation $reservation, Availability $availability): Response|RedirectResponse
    {
        abort_unless($reservation->user_id === $request->user()->id, 404);

        $settings = MealSetting::all()->keyBy(fn (MealSetting $setting) => $setting->meal->value);
        if (! $reservation->canBeCancelled($settings[$reservation->meal->value])) {
            return redirect()->route('reservations')->withErrors(['reservation' => 'Esta reserva não pode mais ser alterada.']);
        }

        $meal = collect($availability->meals($reservation->date, $settings, collect()))->firstWhere('key', $reservation->meal->value);

        return Inertia::render('ReservationEdit', [
            'maxMeals' => Booking::MAX_MEALS,
            'reservation' => [
                ...$reservation->only('id', 'time', 'quantity', 'notes'),
                'title' => $reservation->title(),
                'total' => $reservation->total_cents,
                'prices' => $reservation->mealPrices(),
                'items' => $reservation->items->map->only('dish_id', 'dish_name', 'quantity'),
            ],
            'meal' => $meal,
        ]);
    }

    public function update(Request $request, Reservation $reservation, Booking $booking): RedirectResponse
    {
        abort_unless($reservation->user_id === $request->user()->id, 404);
        $data = $request->validate(self::RULES);
        $difference = $booking->change($reservation, $data['time'], $this->quantities($data['items']), $data['notes'] ?? null, (int) $data['total'])->total_cents - $reservation->total_cents;

        return redirect()->route('reservations', $reservation->date->toDateString())->with('status', 'Reserva alterada.'.match (true) {
            $difference > 0 => ' Descontamos R$ '.Money::toReais($difference).' do seu saldo.',
            $difference < 0 => ' Devolvemos R$ '.Money::toReais(-$difference).' ao seu saldo.',
            default => '',
        });
    }

    public function destroy(Request $request, Reservation $reservation, Booking $booking): RedirectResponse
    {
        abort_unless($reservation->user_id === $request->user()->id, 404);
        $booking->cancel($reservation);

        return back()->with('status', 'Reserva cancelada. O valor voltou para o seu saldo.');
    }

    /**
     * @param  list<array{dish_id: int, quantity: int}>  $items
     * @return array<int, int>
     */
    private function quantities(array $items): array
    {
        $quantities = array_map('intval', array_column($items, 'quantity', 'dish_id'));
        if (array_sum($quantities) > Booking::MAX_MEALS) {
            throw ValidationException::withMessages(['reservation' => 'São permitidas até '.Booking::MAX_MEALS.' refeições por reserva.']);
        }

        return $quantities;
    }
}
