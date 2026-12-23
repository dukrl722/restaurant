<?php

declare(strict_types = 1);

namespace App\Http\Controllers;

use App\Actions\Reservations\CancelReservation;
use App\Models\Reservation;
use Illuminate\Http\RedirectResponse;

class ReservationCancellationController extends Controller
{
    public function store(Reservation $reservation, CancelReservation $cancelReservation): RedirectResponse
    {
        $cancelReservation->handle($reservation);

        return back()->with('status', 'Reserva cancelada. O valor voltou para o seu saldo.');
    }
}
