<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Admin;

use App\Enums\Meal;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexReservationRequest;
use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\User;
use App\Support\DateLabel;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Collection;
use Inertia\Inertia;
use Inertia\Response;

class ReservationController extends Controller
{
    public function index(IndexReservationRequest $request, #[CurrentUser] User $user): Response
    {
        $today        = CarbonImmutable::today();
        $day          = $request->filled('date') ? CarbonImmutable::parse($request->string('date')->toString()) : $today;
        $reservations = Reservation::query()->active()->with(['items', 'user'])->where('date', $day->toDateString())->orderBy('time')->orderBy('id')->get();

        return Inertia::render('Admin/Reservations', [
            'date'      => $day->toDateString(),
            'dateLabel' => DateLabel::format($day, 'long'),
            'canCancel' => $user->isAdmin() && !$day->isBefore($today),
            'canServe'  => !$day->isAfter($today),
            'meals'     => array_map(fn(Meal $meal): array => $this->mealRow($meal, $reservations->where('meal', $meal)->values(), $user->isAdmin()), Meal::cases()),
        ]);
    }

    /**
     * @param  Collection<int, Reservation>  $reservations
     * @return array<string, mixed>
     */
    private function mealRow(Meal $meal, Collection $reservations, bool $showMoney): array
    {
        return [
            'key'    => $meal->value,
            'name'   => $meal->label(),
            'total'  => $reservations->sum('quantity'),
            'served' => $reservations->whereNotNull('served_at')->sum('quantity'),
            'refund' => $showMoney ? $reservations->whereNull('served_at')->sum('total_cents') : null,
            'dishes' => $reservations->toBase()->flatMap(fn(Reservation $r) => $r->items->all())->groupBy('dish_name')
                ->map(fn($items, $name): array => ['name' => $name, 'quantity' => $items->sum(fn(ReservationItem $item): int => $item->quantity)])->values(),
            'reservations' => $reservations->map(fn(Reservation $r): array => [
                'id'           => $r->id,
                'time'         => $r->time,
                'customer'     => $r->user->name,
                'registration' => $r->user->registration,
                'items'        => $r->summary(),
                'notes'        => $r->notes,
                'refund'       => $showMoney ? $r->total_cents : null,
                'served'       => $r->served_at?->format('H:i'),
            ]),
        ];
    }
}
