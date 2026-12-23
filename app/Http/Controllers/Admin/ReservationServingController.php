<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Admin;

use App\Actions\Reservations\ServeReservation;
use App\Http\Controllers\Controller;
use App\Models\Reservation;
use Illuminate\Http\RedirectResponse;

class ReservationServingController extends Controller
{
    public function store(Reservation $reservation, ServeReservation $serveReservation): RedirectResponse
    {
        $serveReservation->handle($reservation);

        return back();
    }
}
