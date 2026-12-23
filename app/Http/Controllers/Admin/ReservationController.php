<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Meal;
use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Services\Booking;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Lista para a cozinha e o salão. */
class ReservationController extends Controller
{
    public function index(Request $request): Response
    {
        $data = $request->validate(['data' => ['nullable', 'date_format:Y-m-d']]);
        $day = isset($data['data']) ? CarbonImmutable::parse($data['data']) : CarbonImmutable::today();

        // Valores e cancelamento são só da administração.
        $isAdmin = $request->user()->isAdmin();
        $reservations = Reservation::active()->with(['items', 'user'])->where('date', $day->toDateString())->orderBy('time')->orderBy('id')->get();

        return Inertia::render('Admin/Reservations', [
            'date' => $day->toDateString(),
            'dateLabel' => $day->locale('pt_BR')->isoFormat('dddd, D [de] MMMM'),
            'canCancel' => $isAdmin && ! $day->isBefore(CarbonImmutable::today()),
            'canServe' => ! $day->isAfter(CarbonImmutable::today()),
            'meals' => array_map(function (Meal $meal) use ($reservations, $isAdmin) {
                $list = $reservations->where('meal', $meal)->values();

                return [
                    'key' => $meal->value,
                    'name' => $meal->label(),
                    'total' => $list->sum('quantity'),
                    'served' => $list->whereNotNull('served_at')->sum('quantity'),
                    'refund' => $isAdmin ? $list->whereNull('served_at')->sum('total_cents') : null,
                    'dishes' => $list->flatMap->items->groupBy('dish_name')->map(fn ($items, $name) => ['name' => $name, 'quantity' => $items->sum('quantity')])->values(),
                    'reservations' => $list->map(fn (Reservation $r) => [
                        'id' => $r->id, 'time' => $r->time, 'customer' => $r->user->name, 'items' => $r->summary(), 'notes' => $r->notes, 'refund' => $isAdmin ? $r->total_cents : null, 'served' => $r->served_at?->format('H:i'),
                    ]),
                ];
            }, Meal::cases()),
        ]);
    }

    public function serve(Request $request, Reservation $reservation, Booking $booking): RedirectResponse
    {
        abort_if($reservation->date->isAfter(CarbonImmutable::today()), 403, 'Só é possível servir reservas de hoje ou de dias passados.');
        $booking->markServed($reservation, $request->validate(['served' => ['required', 'boolean']])['served']);

        return back();
    }

    public function cancel(Request $request, Reservation $reservation, Booking $booking): RedirectResponse
    {
        $this->ensureNotPast($reservation->date);

        return $this->cancelAll([$reservation->id], $request, $booking);
    }

    public function cancelMeal(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d'], 'meal' => ['required', Rule::enum(Meal::class)]]);
        $this->ensureNotPast(CarbonImmutable::parse($data['date']));

        return $this->cancelAll(Reservation::active()->where('date', $data['date'])->where('meal', $data['meal'])->pluck('id')->all(), $request, $booking);
    }

    /** @param list<int> $ids */
    private function cancelAll(array $ids, Request $request, Booking $booking): RedirectResponse
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'max:255']], attributes: ['reason' => 'motivo'])['reason'];
        $count = $booking->cancelByAdmin($ids, $reason, $request->user());

        return back()->with('status', match ($count) {
            0 => 'Nenhuma reserva para cancelar: já estavam canceladas ou servidas.',
            1 => 'Reserva cancelada. O valor voltou para o saldo do cliente, que será avisado por e-mail.',
            default => "{$count} reservas canceladas. Os valores voltaram para o saldo dos clientes, que serão avisados por e-mail.",
        });
    }

    private function ensureNotPast(CarbonImmutable $day): void
    {
        abort_if($day->isBefore(CarbonImmutable::today()), 403, 'Reservas de dias passados não podem ser canceladas.');
    }
}
