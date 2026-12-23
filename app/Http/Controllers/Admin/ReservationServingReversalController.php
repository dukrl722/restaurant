<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Admin;

use App\Actions\Reservations\UndoReservationServing;
use App\Http\Controllers\Controller;
use App\Models\Reservation;
use Illuminate\Http\RedirectResponse;

class ReservationServingReversalController extends Controller
{
    public function store(Reservation $reservation, UndoReservationServing $undoReservationServing): RedirectResponse
    {
        $undoReservationServing->handle($reservation);

        return back();
    }
}
