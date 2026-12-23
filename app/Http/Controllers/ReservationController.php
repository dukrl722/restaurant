<?php

namespace App\Http\Controllers;

use App\Enums\Meal;
use App\Models\Dish;
use App\Models\MealSetting;
use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Services\Booking;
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
    public function index(Request $request, ?string $date = null): Response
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
            'meals' => $selected ? $this->meals(CarbonImmutable::parse($selected), $settings, $upcoming) : [],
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
            'time' => ['required', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:255'],
            'total' => ['required', 'integer'],
            'items' => ['required', 'array', 'max:'.Booking::MAX_MEALS],
            'items.*.dish_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:'.Booking::MAX_MEALS],
        ]);

        $quantities = array_map('intval', array_column($data['items'], 'quantity', 'dish_id'));
        if (array_sum($quantities) > Booking::MAX_MEALS) {
            throw ValidationException::withMessages(['reservation' => 'São permitidas até '.Booking::MAX_MEALS.' refeições por reserva.']);
        }

        $booking->reserve($request->user(), CarbonImmutable::parse($data['date']), Meal::from($data['meal']), $data['time'], $quantities, $data['notes'] ?? null, (int) $data['total']);

        return redirect()->route('reservations', $data['date'])->with('status', 'Reserva confirmada. O valor foi descontado do seu saldo.');
    }

    public function destroy(Request $request, Reservation $reservation, Booking $booking): RedirectResponse
    {
        abort_unless($reservation->user_id === $request->user()->id, 404);
        $booking->cancel($reservation);

        return back()->with('status', 'Reserva cancelada. O valor voltou para o seu saldo.');
    }

    /** @return list<array<string, mixed>> */
    private function meals(CarbonImmutable $day, $settings, $upcoming): array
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
