<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Admin;

use App\Actions\Reservations\CancelReservationsByRestaurant;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CancelReservationRequest;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;

class ReservationCancellationController extends Controller
{
    public function store(CancelReservationRequest $request, #[CurrentUser] User $user, Reservation $reservation, CancelReservationsByRestaurant $cancelReservationsByRestaurant): RedirectResponse
    {
        $count = $cancelReservationsByRestaurant->handle([$reservation->id], $request->string('reason')->toString(), $user);

        return back()->with('status', $count === 0
            ? 'Nenhuma reserva para cancelar: já estavam canceladas ou servidas.'
            : 'Reserva cancelada. O valor voltou para o saldo do cliente, que será avisado por e-mail.');
    }
}
