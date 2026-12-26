<?php

declare(strict_types = 1);

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\CurrentUser;
use Inertia\Inertia;
use Inertia\Response;

class BarcodeController extends Controller
{
    public function show(#[CurrentUser] User $user): Response
    {
        $reservations = Reservation::query()->active()->with('items')->whereBelongsTo($user)->where('date', CarbonImmutable::today()->toDateString())->orderBy('time')->get();

        return Inertia::render('Barcode', [
            'name'         => $user->name,
            'category'     => $user->category->label(),
            'code'         => $user->entryCode(),
            'reservations' => $reservations->map(fn(Reservation $reservation): array => [
                'id'     => $reservation->id,
                'meal'   => $reservation->meal->label(),
                'time'   => $reservation->time,
                'items'  => $reservation->summary(),
                'served' => $reservation->served_at?->format('H:i'),
            ]),
        ]);
    }
}
