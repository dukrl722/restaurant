<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Admin;

use App\Actions\Reservations\ServeByCode;
use App\Enums\Meal;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreEntryRequest;
use App\Models\Reservation;
use App\Models\TimeSlot;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EntryController extends Controller
{
    public function create(Request $request): Response
    {
        $served = Reservation::query()->with(['items', 'user'])->find($request->session()->get('served'));

        return Inertia::render('Admin/Entry', [
            'meals'      => array_map(fn(Meal $meal): array => ['key' => $meal->value, 'name' => $meal->label()], Meal::cases()),
            'dinnerFrom' => $this->dinnerFrom(),
            'served'     => $served instanceof Reservation ? [
                'id'       => $served->id,
                'customer' => $served->user->name,
                'category' => $served->user->category->label(),
                'meal'     => $served->meal->label(),
                'time'     => $served->time,
                'items'    => $served->summary(),
                'notes'    => $served->notes,
            ] : null,
        ]);
    }

    public function store(StoreEntryRequest $request, ServeByCode $serveByCode): RedirectResponse
    {
        $reservation = $serveByCode->handle($request->string('code')->toString(), Meal::from($request->string('meal')->toString()));

        return to_route('admin.entries.create')->with('served', $reservation->id);
    }

    private function dinnerFrom(): string
    {
        $lastLunch   = TimeSlot::query()->where('meal', Meal::Lunch)->max('time');
        $firstDinner = TimeSlot::query()->where('meal', Meal::Dinner)->min('time');

        if (!is_string($lastLunch) || !is_string($firstDinner)) {
            return is_string($firstDinner) ? '00:00' : '24:00';
        }

        $lunch = CarbonImmutable::parse($lastLunch);

        return $lunch->addMinutes(intdiv((int) $lunch->diffInMinutes(CarbonImmutable::parse($firstDinner)), 2))->format('H:i');
    }
}
