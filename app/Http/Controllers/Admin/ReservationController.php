<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Meal;
use App\Http\Controllers\Controller;
use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Lista para a cozinha e o salão. */
class ReservationController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $data = $request->validate(['data' => ['nullable', 'date_format:Y-m-d']]);
        $day = isset($data['data']) ? CarbonImmutable::parse($data['data']) : CarbonImmutable::today();

        $reservations = Reservation::active()->with(['items', 'user'])->where('date', $day->toDateString())->orderBy('time')->orderBy('id')->get();

        return Inertia::render('Admin/Reservations', [
            'date' => $day->toDateString(),
            'dateLabel' => $day->locale('pt_BR')->isoFormat('dddd, D [de] MMMM'),
            'meals' => array_map(function (Meal $meal) use ($reservations) {
                $list = $reservations->where('meal', $meal)->values();

                return [
                    'key' => $meal->value,
                    'name' => $meal->label(),
                    'total' => $list->sum('quantity'),
                    'dishes' => $list->flatMap->items->groupBy('dish_name')->map(fn ($items, $name) => ['name' => $name, 'quantity' => $items->sum('quantity')])->values(),
                    'reservations' => $list->map(fn (Reservation $r) => [
                        'id' => $r->id, 'time' => $r->time, 'customer' => $r->user->name, 'items' => $r->summary(), 'notes' => $r->notes,
                    ]),
                ];
            }, Meal::cases()),
        ]);
    }
}
